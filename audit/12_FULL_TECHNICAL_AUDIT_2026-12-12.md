# LAK44: Full Technical, Financial, Security & DevOps Audit
**Date:** 2026-12-12 · **Scope:** `C:\Users\JONI\Documents\lak44-main` (Laravel 12 + React SPA, MySQL, MHPay gateway, SoftAPI / World-Casino game provider)
**Mode:** Read-only. No code, schema or data was changed, and no transactions were run. Secrets were not read; `.env` was inspected for non-secret keys only.
**Evidence base:** source code, migrations, and production logs `storage/logs/laravel-2026-12-03..12.log` (about 88.8k game callbacks and 140 MHPay webhook deliveries).
**Team:** Orchestrator (financial, callback, logs and DevOps review), `mj-security` (auth, authZ, input handling), `mj-database` (schema and integrity). I spot-checked each agent's key claims against the code.

Legend: **CONFIRMED** = proven by code and/or logs. **PLAUSIBLE** = the code allows it, but it depends on payload or live data I could not see.

---

## A. Executive Summary

The money core (MHPay deposits and payouts) was written carefully. It verifies every deposit against the gateway API, uses row locks, and has idempotent terminal states. **The production problems come mainly from the edges around it:**

1. **MHPay webhooks are being rejected in production.** There were 127 "invalid or missing signature" rejections between Dec 3 and Dec 12, still happening today. Only test pings were accepted. Deposits are therefore credited only when the player returns to the site or when the every-minute reconcile cron runs (and that cron only looks back 3 days). This is the main cause of the reported "callback inconsistencies" and "paid but not credited" complaints.
2. **The game-provider wallet callback (`SoftApiService::handleCallback`) causes the unexpected balance increases and decreases and the bet-history mismatches:**
   - refunds are credited without proof that a matching bet was ever debited;
   - wins matched by round do not store their own serial, so a retried win is not recognised;
   - 7,743 `settle 0/0` callbacks mark real pending bets as `loss`;
   - no database uniqueness key backs any of this.
3. **Game bets and wins never write to the `transactions` ledger.** The balance therefore cannot be reconciled against "transaction history" by design. That alone explains most "balance does not match history" reports.
4. **Security:** a confirmed admin-to-super-admin privilege escalation, unthrottled bonus-paying registration, a password-guessing oracle in the referral portal, and the client IP resolving to Cloudflare edges (rate limits and audit IPs are wrong).
5. **DevOps:** code was deployed before its migrations (SQL "unknown column" / "table doesn't exist" errors in production). The scheduler (cron) is mandatory but unverified. The single 73 MB `laravel.log` is unrotated. The provider launch API times out often.

**Overall health:** functional but **not financially reconcilable** and **not safe against provider and gateway edge cases**. Risk: **High**.

---

## B. Critical Issues

| ID | Issue | Status |
|---|---|---|
| C-1 | MHPay webhooks rejected (signature) → deposits rely only on polling; >3-day-old pending deposits are never credited | CONFIRMED (logs) |
| C-2 | Game refund/cancel credits balance with no matching debited bet; refund after settlement re-credits the stake without reversing the win | CONFIRMED (code) / exposure PLAUSIBLE (payload not logged) |
| C-3 | A win matched via `game_round` fallback does not persist its serial → a provider retry of that win credits again | CONFIRMED (code); no retries observed in logs yet |
| C-4 | No ledger for game money: bets and wins are absent from `transactions`, so balances cannot be audited | CONFIRMED |
| C-5 | Admin with `manage_roles` can make themselves Super Admin | CONFIRMED |

---

## C. Financial & Callback Findings

### C-1 MHPay webhook signature failures (CONFIRMED, Critical)
- **Evidence:** `MHPay webhook rejected: invalid or missing signature` occurred 127 times: Dec 3 (6), Dec 4 (27), Dec 5 (29), Dec 6 (45), Dec 7 (7), Dec 8 (9), Dec 9–11 (3/day), Dec 12 (1 at 04:23). Over the same period only 4 deliveries passed, all `*.test_ping`. Six rejections came from `127.0.0.1` (local manual tests).
- **Code:** `AutoPaymentController::webhook` (`app/Http/Controllers/AutoPaymentController.php:224-243`) and `MhPayClient::verifyWebhookSignature` (`app/Services/MhPay/MhPayClient.php:233-264`). When `X-MHPAY-Signature-V2` and `X-MHPAY-Delivery` are present, **only V2 is accepted**, computed as `HMAC(secret, t.".".deliveryId.".".rawBody)` with 300 s tolerance.
- **Root-cause hypothesis (needs one check):** test pings (V1 header) pass with the same secret set, while real events fail. That points to either:
  - (a) a V2 format or field-order mismatch with the gateway's real implementation, or
  - (b) real events being signed with the *branch* secret while the configured secret differs, or
  - (c) server clock drift beyond 300 s.

  Action: capture one rejected delivery's headers (not the body) and compare them with the MHPay docs. Also check `date` / NTP on the VPS.
- **Impact chain:**
  - Credits happen only through `verifyDeposit` (the player returns to `/deposit?mhpay_ref=`) or `mhpay:reconcile` (`routes/console.php:24-27`).
  - Reconcile only selects deposits from the **last 3 days** (`ReconcileGatewayPaymentsCommand.php:28-34`). A manual-pending deposit approved by the gateway after 3 days is **never credited automatically**.
  - If the cron is not running on the VPS, *no* deposit is credited without the player's return.

### C-1b Unverified state changes from webhooks (CONFIRMED, High)
- `classifyDepositWebhook` (`AutoPaymentService.php:632-664`) treats **any** event with status `PENDING` as `manual_pending` and moves the session `pending → manual_pending` **without calling the verify API** (`:506-543`). Result: `reopenDeposit` then refuses ("already submitted and awaiting manual verification", `:343-345`) even though the user has not paid. This matches the user-facing "cannot reopen invoice" errors.
- A `cancel` webhook on a `manual_pending` session closes it as **CANCELLED** even when the verify API still reports PENDING (`:578-580`). CANCELLED is terminal and excluded from reconcile. If the gateway later approves (manual approval after an operator mistake or a delayed sequence), **the player paid but is never credited**.
- The V1 signature (no timestamp) is accepted for all events, not only test pings (`MhPayClient.php:258-263`). A captured V1 cancel can be **replayed indefinitely** to cancel a manual-pending deposit.

### C-1c Other gateway observations
| # | Finding | Status | Ref |
|---|---|---|---|
| 1 | Webhook runs `syncDeposit` synchronously: up to 3 attempts × 20 s timeout plus backoff, so a delivery can take more than 60 s. The gateway does not retry, so a timed-out delivery is lost. | CONFIRMED | `MhPayClient.php:29-30,153-201`, `AutoPaymentController.php:279-296` |
| 2 | `syncDeposit` saves `$tx` **outside** the row lock. The mismatch branch sets `status=needs_review` on an unlocked model and can overwrite a concurrent `success`. | CONFIRMED (race window small) | `AutoPaymentService.php:370-396` |
| 3 | `SESSION_NOT_FOUND` (404) from verify is treated as a transient error, so the session keeps being polled for 3 days with no terminal state (8 occurrences in logs). | CONFIRMED | `:375-379` |
| 4 | Payout create returned `INSUFFICIENT_BALANCE` (7), `SECURITY_HEADERS_REQUIRED` 401 (2), `WITHDRAW_METHOD_DISABLED`, `AMOUNT_OUT_OF_RANGE`. These were correctly refunded as 4xx, but 401 `SECURITY_HEADERS_REQUIRED` means *withdraw request signing was OFF while the gateway requires it*, which is a config error. | CONFIRMED (logs) | `:1085-1089` |
| 5 | `POST /payment/create` and `/payment/gateways` returned `403 UNAUTHORIZED_DOMAIN` 13 times. The X-Domain / branch-origin setting was wrong at times, so players saw "gateway not responding". | CONFIRMED (logs) | `MhPayClient.php:117-127` |
| 6 | `RETURNED` payout status is treated as "open" forever, then `needs_review` after 7 days. There is no refund path. | CONFIRMED | `AutoPaymentService.php:42` |
| 7 | `failPayout` marks the gateway tx FAILED **without refund** if the linked withdrawal is no longer `pending`. The admin UI blocks manual edits on gateway withdrawals, so the risk is low. | CONFIRMED (guarded) | `:1193`, `AdminController.php:1017-1020` |
| 8 | `submitWithdraw` deducts with `max(0, balance - amount)`. This is safe because withdrawable ≤ balance, but the clamp would hide a negative result instead of failing. | Low | `:974` |

**Verified correct:** deposit amount and currency are verified against the API (`:742-756`); credit is under a gateway-row lock plus a player-row lock; terminal states are idempotent; the unique `deposit_requests.transaction_id = 'MHPAY-'+uuid` prevents a second credit; the admin cannot manually refund gateway withdrawals.

### C-2 Game callback refunds credit blindly (CONFIRMED code, High→Critical)
`SoftApiService::handleCallback` (`app/Services/SoftApiService.php:1428-1581`):
- If no `BetRecord` matches (by original serial, serial or round), the refund is **still credited** (`:1494-1516`) and a new `REF-…` record is created (`:1543-1557`).
- **Log evidence:** all **33 real-provider cancel callbacks (negative `bet`)** have serials that match **no** prior bet serial. Their linkage therefore depends on `original_*`/`game_round` fields that are not logged. If those are absent, every cancel was a blind credit. If the original bet had been *rejected* (we returned 400 "Insufficient balance", so no debit happened), the cancel still credits money that was never taken. **That is an unexpected balance increase.**
- Refund idempotency only blocks `status === 'refunded'` (`:1484`). A cancel/rollback for a bet already `win`/`loss`/`settled` **credits the stake again and does not reverse the win**.
- With no serial and only `game_round`, the fallback searches `status='pending'` only, so a second identical refund is not detected and credits twice.

### C-3 Win idempotency hole (CONFIRMED code; latent)
- Real wins arrive with their own UUID serial (3,705 wins; **0** share a serial with a bet). They are matched to the bet through the `game_round` pending fallback (`:1614-1631`), and the bet row is then updated **without storing the win serial** (`:1746-1750`).
- A provider retry of the same win finds nothing by serial and no pending bet in the round. It is then processed as a *new* win (`netChange = winAmount - 0`, `:1652`), which is a **double credit**.
- The logs show no real retries this week, but any timeout or 500 on our side (the callback catches only `\Exception`, `:1867`) will trigger them.
- **DB:** there is no unique key on `bet_records(serial_number)` or `live_bets(serial_number)`. `bet_id` contains `uniqid()`, so its unique index never blocks a duplicate (DB agent, `SoftApiService.php:1759,1839`). Referral commission dedupe keys on that same `bet_id`, so a duplicate bet also yields a duplicate commission (PLAUSIBLE).

### C-3b `settle` with 0/0 corrupts bet history (CONFIRMED, High)
- 7,743 real `Action=settle, Bet=0, Win=0` callbacks were received. `settle` is not in the balance-check list (`:1393-1394`). With `win<=0` it is a **loss action** (`:1610-1611`), so it attaches to the **oldest pending bet in the round** and marks it `loss` (`:1730-1750`). If there is no round, it creates a 0-amount `loss` record.
- A real win for that bet then finds no pending row and creates a separate record. The balance stays correct, but bet history, VIP cashback eligibility, and referral and turnover reporting are wrong. This is a direct cause of "transaction status incorrect" complaints.

### C-3c Combined callbacks
18,008 real callbacks carry `bet>0 && win>0` with an **empty action**. Inference has no branch for that case (`:1314-1326`), so they fall into the "generic" branch. The money math is correct, but the action is unclassified. This works, but by accident.

### C-4 Ledger design (CONFIRMED, High)
- Game bets, wins and refunds (≈88k events/week) write only `bet_records` / `live_bets`, **never `transactions`**.
- Daily reward (`ProfileController.php:727-760`) credits `bonus_balance` and writes a `transactions` row whose `balance_after` = `balance + bonus_balance` (a mixed figure).
- `transactions` has no unique reference key (DB agent).
- **Consequence:** `players.balance` cannot be reproduced from any single table. "Balance vs history" mismatches are structural, not random.

### C-5 Turnover / withdrawable logic
- `Player::getNonWithdrawableBalanceAttribute()` (`app/Models/Player.php`, accessor) **shadows the `non_withdrawable_balance` column**. Every read returns `balance − min(balance, bet_win_balance)`.
- `addNonWithdrawableFunds()` reads that computed value (which already includes the new credit) and adds the credit again. `required_turnover` is therefore inflated (≈ deposit counted twice) and the stored column is meaningless (CONFIRMED).
- Withdrawable = `bet_win_balance`, which is increased by the **gross** win amount (`SoftApiService.php:1698`), not net. A player who stakes 1,000 and wins 1,000 back (net 0) unlocks 1,000 as withdrawable. This is a business-rule weakness and a bonus-abuse vector (CONFIRMED).
- A stale `User` instance (same `players` row, loaded before the lock) overwrites `current_turnover` after the locked `Player` save (`:1715-1724`). Concurrent callbacks lose turnover increments (Low).

### C-6 Other money paths
| # | Finding | Status | Ref |
|---|---|---|---|
| 1 | Daily reward claim: check-then-insert with no lock, no unique key and no throttle. Parallel requests claim multiple times. | CONFIRMED | `ProfileController.php:697-760`, `routes/web.php:282` |
| 2 | Voucher claims: row-locked in code, but `voucher_claims` has no unique `(voucher_id, player_id)` | PLAUSIBLE | DB agent |
| 3 | Agent approve of a player withdrawal credits commission to **both** `agents.commission_balance` and `agent_profiles.commission_balance` | PLAUSIBLE double-count (depends on which one conversion reads) | `AgentController.php:1281-1297` |
| 4 | Admin deposit approval, admin withdrawal status, player withdraw (API and web), agent transfers, VIP cashback, free spin, referral transfer: all use `lockForUpdate` + a status guard | OK | various |
| 5 | Manual deposit amount is player-declared; correctness depends on the admin checking it against the MFS statement | Process risk | `PlayerApiController.php:621-700` |

---

## D. Security Findings

| Sev | Finding | Status | Ref |
|---|---|---|---|
| **High** | Role edit/create lets any `manage_roles` admin sync permissions onto any role and rename a role to slug `super-admin`, so they become Super Admin | CONFIRMED | `AdminRoleController.php:65-81`, `Admin.php:48-59` |
| High | `isSuperAdmin()` hard-codes `username === 'admin'`; migration and seeder insert default admin/agent/player accounts with fixed passwords when the tables are empty | PLAUSIBLE (check prod passwords) | `2026_08_07_000001…:180-235`, `DatabaseSeeder.php:131-147` |
| High | Game-callback auth: a plain (unencrypted) callback is trusted on a static token carried **in the URL query** (logged by web server/CDN). The body has no HMAC, so anyone with the token can post wins. The encrypted variant uses AES-256-**ECB** (no integrity). | CONFIRMED | `SoftApiService.php:114-120,1160-1195,1121-1123` |
| Medium | Client IP resolves to **Cloudflare edge IPs** (all 127 webhook rejections logged 172.68/172.69/162.158.x). `CF-Connecting-IP` is not used anywhere. All `throttle:` limits are shared per edge (false 429s for real users, weak brute-force protection), and audit/login IPs are wrong. `trustProxies('*')` also allows XFF spoofing if the origin is reachable directly. | CONFIRMED (logs + code) | `bootstrap/app.php:17` |
| Medium | `POST /register`, `/profile/register` are unthrottled and pay a signup bonus; the captcha answer is returned by the API | CONFIRMED | `routes/web.php:250-251`, `PlayerApiController.php:959-966` |
| Medium | Referral `link-player` is an unthrottled player-password oracle; `search-user` enumerates players | CONFIRMED | `ReferralPortalController.php:427-435`, `routes/web.php:715-717` |
| Medium | Admin login has no 2FA | CONFIRMED | `AdminAuthController.php:20-55` |
| Medium | Sessions and remember-me survive password reset or change | CONFIRMED | `PlayerSecurityController.php:286-293`, `ProfileController.php:1148-1154` |
| Medium | Firebase service-account key upload sits under `manage_promotions`; the key file exists in `storage/app/` (not web-served) | CONFIRMED | `routes/web.php:511`, `AdminNotificationController.php:157-167` |
| Low | Security PIN is never verified anywhere and is set without the old PIN; default PIN for staff-created accounts | CONFIRMED | `ProfileController.php:1163-1206` |
| Low | GET logout and GET state-changing admin routes (sync, launch) | CONFIRMED | `routes/web.php:253,288,404,411,439,451` |
| Low | `top-balance-players` API has no permission check (phones + balances to any staff) | CONFIRMED | `routes/web.php:423` |
| Low | `updateSettings` stores any non-denylisted key | CONFIRMED | `AdminController.php:1391-1426` |
| Low | Weak CSP (`unsafe-inline`, `unsafe-eval`); raw `$e->getMessage()` returned for DomainExceptions (user-facing only, acceptable) | CONFIRMED | `SecurityHeaders.php:23` |
| Low | `admin` APK publicly downloadable from `public/apk/` | CONFIRMED | not decompiled |
| Info | Callback logs record member account + amounts at INFO for every bet (≈90k lines/week) | CONFIRMED | `SoftApiService.php:1328` |
| OK | SQLi (bindings only), Blade/React XSS sinks sanitized, uploads via `SafeUpload`, CSRF exceptions limited to 4 server-to-server routes, OTP design, session regeneration on login, no `$request->all()` mass-assignment sinks; dependencies recent (no offline CVE audit possible) | Verified | |

---

## E. DevOps Findings
*No server/SSH access was available. Only repository config and logs were reviewed, and every item marked "verify" must be checked on the VPS.*

| Sev | Finding | Evidence |
|---|---|---|
| High | **Code deployed before migrations:** `Unknown column 'payment_type'` (11×, Dec 5) and `Table 'gateway_transactions' doesn't exist` (2×, Dec 4) in production. No deploy script enforces `migrate --force` before switching code. | logs |
| High | **Scheduler is load-bearing:** deposit/payout reconciliation, commission conversion and log cleanup all need `* * * * * php artisan schedule:run`. It is unverified on the VPS, and if it is missing, deposits stay pending. `withoutOverlapping(10)` uses a DB cache lock; a crashed run blocks for 10 min. | `routes/console.php` |
| Medium | Game launch API unstable: **155 × cURL 28 connect timeout** and 45 × provider code 9 errors. Players see "game failed to load". | logs |
| Medium | SMS/OTP delivery failures: 34 SMSLab HTTP errors, 28 + 10 OTP delivery failures, 8 timeouts. Phone verification gates withdrawals, so this blocks payouts. | logs |
| Medium | `laravel.log` is 73 MB and was last written Dec 3 (old single channel, never rotated). Daily logs are ~2.5 MB/day, mostly callback INFO lines. | `storage/logs` |
| Medium | Session, cache and queue all on MySQL (`database` drivers). Every callback does `Schema::hasTable('wallets')` (×2–3) and `Cache::put` ×2 against MySQL, so ≈88k callbacks/week add several extra queries each. Use Redis for cache/session. | `.env` keys, `SoftApiService.php:1342,1418,1643` |
| Medium | Client IP behind Cloudflare not restored (see D). Configure trusted CF ranges and real-IP at the web server, and lock the origin to CF IPs. | logs |
| Low | Test-suite fixtures (`TICKET-DUP-100`, `LEGIT-…`) appear in the production log on Dec 3, so PHPUnit was run on the production host (sqlite in-memory, but it shares the log channel). | logs, `phpunit.xml` |
| Low | `open_basedir` in `.user.ini` (aaPanel layout `/www/wwwroot/lak44-main`) is good. `APP_DEBUG=false`, `APP_ENV=production` and `SESSION_SECURE_COOKIE=true` are set correctly. A leftover ACME challenge file in `public/.well-known`. | `.env` (non-secret keys) |
| Verify | PHP-FPM pool size and timeouts (webhook can exceed 60 s), MySQL `innodb_lock_wait_timeout`, backups (DB + `storage/app`), firewall (origin restricted to CF), disk/CPU/memory, TLS on origin, file ownership of `storage/` and `public/uploads`. | not accessible |

---

## F. Database Findings (from `mj-database`, spot-verified)
- Money columns are all `DECIMAL(x,2)`, which is good. They are signed and have no non-negative CHECK.
- **`users` and `wallets` were dropped** in `2026_10_25_000006`, and `User` now maps to `players`. 11 `Schema::hasTable('wallets')` guards and the `WalletRepository` / `FinancialTransactionService` code remain as dead paths. If `wallets` ever reappears, balances fork (High, latent).
- **Missing idempotency constraints:** `bet_records.serial_number`, `live_bets.serial_number`, `transactions.reference_id`, `voucher_claims(voucher_id, player_id)`, `user_rewards(player_id, type, date)`, `gateway_transactions.idempotency_key`, `gateway_webhook_events(delivery_id)`.
- `deposit_requests.transaction_id` unique is **conditionally skipped** if duplicates existed at migration time (`2026_12_03_000001:31-39`). **Verify it exists in production** (`SHOW INDEX FROM deposit_requests`).
- **Destructive, partially irreversible migrations:**
  - `000004` overwrites `players.balance` from `wallets` via a `username OR phone` join; re-running it reverts balances.
  - `000006` drops tables, and `down()` restores only `users`.
  - Several `down()` methods drop money columns.
  - **Never run `migrate:rollback` in production.**
- Backfill by username/phone left `player_id = NULL` on unmatched historical transactions and deposits. Those rows are invisible in player history (PLAUSIBLE).
- `agent_transactions` FK dropped, and `agent_id` is ambiguous between `agents.id` and `agent_profiles.id`.
- Duplicate migration timestamps (2 pairs): deterministic but fragile.
- Index gaps: `gateway_transactions(status, last_checked_at)` for the reconcile sweep, `live_bets(status, placed_at)`.

---

## G. User Experience Findings
| Symptom users report | Traced cause |
|---|---|
| "I paid but balance didn't increase" | C-1 webhooks rejected → depends on cron / return page; 3-day reconcile window; cancel webhook on manual-pending is terminal |
| "Can't reopen my payment" | PENDING webhook flips session to `manual_pending` without verify (C-1b) |
| "Gateway not responding" | 403 `UNAUTHORIZED_DOMAIN` config episodes; gateway list cache fallback empty |
| "Balance went up/down unexpectedly" | Blind refunds (C-2), win retry (C-3), stake re-credit on rollback after settlement |
| "Bet shows loss but I won" / wrong status | `settle 0/0` marks pending bet `loss` (C-3b); separate win record created |
| "Balance doesn't match history" | Game money not in `transactions` (C-4); reward `balance_after` mixes bonus |
| "Withdrawable amount wrong / turnover never finishes" | Accessor shadowing + double-counted `required_turnover` (C-5) |
| "Too many requests" on login/OTP | Throttles keyed on shared Cloudflare edge IPs |
| "Game won't open" | Provider timeouts (155) |
| "OTP not received" → can't withdraw | SMS provider failures |
| Withdrawal refunded immediately | Gateway `INSUFFICIENT_BALANCE` (merchant float) / signing misconfig |

---

## H. Root Cause Analysis (summary)
1. **Callback failures:** the webhook HMAC (V2) check fails for real events (`MhPayClient.php:240-256`), and recovery depends on a cron with a 3-day window (`ReconcileGatewayPaymentsCommand.php:31`).
2. **Unexpected balance changes:** `SoftApiService::handleCallback` resolves provider events by heuristics (serial → round → oldest pending) instead of a provider transaction key. It:
   - credits refunds without a debited counterpart (`:1494`);
   - does not record win serials (`:1746`);
   - has no DB unique constraints.
3. **History mismatch:** game money bypasses the `transactions` ledger, and `balance_after` semantics are inconsistent.
4. **Turnover errors:** the legacy accessor `getNonWithdrawableBalanceAttribute` shadows a stored column that other code still writes.
5. **Operational errors:**
   - deployment without migrations;
   - gateway configuration drift (domain, signing);
   - Cloudflare real-IP not configured.

---

## I. Recommended Fixes (prioritised; implementation guidance only, nothing applied)
1. **Webhook signature (P0):** log the received signature header names, delivery id and timestamp skew for one rejected delivery (no body or secret), and compare with the MHPay docs. Fix the secret or format. Restrict V1 to `*.test_ping`. Add NTP.
2. **Reconcile safety net (P0):**
   - Extend the deposit window to the gateway's maximum manual-approval period, e.g. 14–30 days, with a back-off schedule.
   - Never move to CANCELLED/MANUAL_PENDING without the verify API confirming it.
   - Treat `SESSION_NOT_FOUND` after expiry as expired.
   - Add an admin "stuck deposits" view.
3. **Game callback idempotency (P0):** add a `provider_transactions` table with a UNIQUE `(provider, txn_id)` and an `action`, written in the same DB transaction as the balance change. A duplicate key means returning the stored result.
   - Refunds must reference a debited bet and only refund what was debited and not yet refunded.
   - Rollback of a settled bet must reverse the win.
   - `settle 0/0` must be a no-op or a round-close only.
   - Obtain the provider's callback spec for `original_serial` / `round` fields before coding.
4. **Ledger (P1):** write every balance mutation, game included, to `transactions` (or a new `ledger_entries`) with signed amount, `balance_before` / `balance_after` and a unique reference. Then run a nightly reconciliation job: `SUM(ledger) == players.balance`.
5. **Privilege escalation (P0):** restrict role management to super admin, reserve the `super-admin` / `admin` slugs, remove the `username === 'admin'` shortcut, and confirm the default passwords were changed.
6. **Real IP (P1):** configure trusted proxies to the Cloudflare ranges (or the web-server `real_ip` module), and firewall the origin to CF only. Key login throttles by username plus IP.
7. **Abuse controls (P1):**
   - throttle `/register` and `/profile/register`;
   - stop returning the captcha answer;
   - throttle `link-player` and `search-user`;
   - lock and unique-key the daily reward;
   - add a unique key on voucher claims.
8. **Turnover model (P1):** remove the shadowing accessor (or the column) and define one rule. Consider counting **net** wins or wagered turnover for withdrawability.
9. **Callback hardening (P1):** require the encrypted payload or a body HMAC; move the token out of the query string; catch `\Throwable`; drop `Schema::hasTable` calls and the dead wallet paths.
10. **DevOps (P1):** add a deploy script that runs `migrate --force`, then `config:cache` / `route:cache`, then reload. Add a monitored cron, a heartbeat for `mhpay:reconcile`, and Redis for cache and session. Rotate or delete the 73 MB `laravel.log`. Downgrade the callback INFO log. Set up DB backups plus restore tests.
11. **Security (P2):** admin TOTP, session invalidation on password change, move the Firebase key to super-admin, PIN verification, POST-only logout, a permission on `top-balance-players`, a settings allowlist, a stricter CSP.
12. **DB (P2):** the unique indexes listed in F, after de-duplication. Verify the `deposit_requests.transaction_id` unique exists. Never roll back migrations `000004` / `000006`.

---

## J. Overall Risk Assessment
| Level | Items |
|---|---|
| **Critical** | C-1 webhook rejection + 3-day reconcile window; C-2 blind refunds / rollback re-credit; C-3 win retry double credit; C-4 no game ledger (unauditable balances) |
| **High** | Admin privilege escalation; C-1b unverified webhook transitions & V1 replay; `settle 0/0` bet corruption; callback token-only auth; missing DB idempotency keys; deploy-before-migrate; scheduler dependency; default admin identity (plausible) |
| **Medium** | Turnover accessor / double count; gross-win withdrawability; Cloudflare IP / throttles; unthrottled register + bonus; referral password oracle; no admin 2FA; sessions after password reset; Firebase key permission; daily reward race; webhook >60 s; provider/SMS instability; DB-backed cache/session load; 73 MB log |
| **Low** | PIN unused; GET logout; unpermissioned top-balance API; settings denylist; CSP; RETURNED payout; agent commission dual write (plausible); stale User turnover overwrite; public admin APK |
| **Info** | Test runs on prod host; INFO-level callback logging of member/amount; dead wallet code; duplicate migration timestamps |

---

## K. Remediation Roadmap
**Phase 0: today, no code (Owner / ops):**
1. Capture one rejected webhook's headers and fix the MHPay signature config; check server time.
2. Confirm `schedule:run` cron is active and `mhpay:reconcile` runs every minute.
3. Run read-only SQL to find stuck money:
   - `gateway_transactions` in `pending` / `manual_pending` / `needs_review` older than 3 days;
   - `cancelled` deposits that the gateway reports as SUCCESS.
4. Confirm the default admin passwords were changed, and review who holds `manage_roles`.
5. Confirm the `deposit_requests.transaction_id` unique index exists.

**Phase 1: P0 code fixes (needs approval; High-risk, financial):** webhook verification fix, reconcile window and no-verify transitions, role escalation fix, `provider_transactions` idempotency table + refund/win/settle rules, register/link-player throttles, daily reward lock.

**Phase 2: P1 (≈1–2 weeks):** unified ledger + nightly reconciliation report, turnover model cleanup, callback auth hardening, Cloudflare real-IP + origin firewall, deploy script, Redis, log hygiene.

**Phase 3: P2:** admin 2FA, session invalidation, remaining security lows, DB unique indexes after de-dup, dead-code removal, index additions, tests for every money path (duplicate / retry / concurrent cases).

**Phase 4: Data correction (Level 2, Owner approval each time):** after the ledger exists, reconcile historical balances using `bet_records`, `deposit_requests`, `withdrawal_requests` and `gateway_transactions`, and correct only with a reviewed, reversible plan.

### Not verified (honest limits)
- No database or server access: live balances, indexes, cron, PHP-FPM / MySQL / firewall / backups / TLS / resources were not inspected.
- Game callback payload fields (`original_serial`, `round`) are not logged, so refund linkage exposure is inferred.
- The exact cause of the webhook signature failure needs one header capture.
- `composer audit` / `npm audit` were not run (no network).
- APKs not decompiled.
