# 03 — Code Quality & Architecture Audit

Scope: `app/` (~22,700 lines in controllers, services, middleware and repositories), `routes/web.php` (298 route definitions), `resources/views`, `frontend/src`.

## Architecture summary

- **Backend:** Laravel 12.64 monolith, session auth with 5 guards (`player`, `web`→players, `admin`, `agent`, `referral`).
- **Player UI:** React 19 SPA built by Vite into `public/index.html` + `public/assets`, served by a route closure that injects bootstrap JSON (`routes/web.php:125-194`).
- **Admin, agent and referral UIs:** Blade + CDN Tailwind/Alpine.
- **External integrations:** SoftAPI game aggregator, SMS gateways (DevBD/BulkSMSBD/SMSLab), Telegram, Firebase FCM.
- **Data:** MySQL/MariaDB. Cache, session and queue all use the `database` driver.

---

## CQ-01 — Three parallel identity and balance stores kept in sync by hand

- **Severity:** HIGH — CONFIRMED (code)
- **Files:**
  - `app/Services/SoftApiService.php:1229-1546`: writes the balance to `players`, `wallets` **and** `users` in one callback
  - `app/Models/Player.php:386-389`: `Player::wallet()` is `hasOne(Wallet, 'user_id')`
- **Explanation:** After the "restructuring" migrations (`2026_10_25_*`), money lives in `players.balance` but legacy `users` and `wallets` rows are still created and updated. `wallets.user_id` was designed for `users.id`, yet `Player::wallet()` joins it on `players.id`. A player whose `players.id` equals an unrelated `users.id` is therefore attached to someone else's wallet row. Accounts are matched across tables by `username`.
- **Impact:** Balance drift between tables, wrong-account updates (see SEC-08), and very hard reconciliation.
- **Fix:** Pick `players` as the single source of truth. Migrate any remaining readers and stop writing to `users`/`wallets` balances. Put every balance mutation behind one ledger service (an append-only `transactions` table with `balance_before`/`balance_after`).
- **Priority:** P1 (design), executed carefully with backups.

## CQ-02 — Very large controllers and services ("god classes")

- **Severity:** MEDIUM — CONFIRMED

| File | Lines |
|---|---|
| `app/Http/Controllers/AdminController.php` | 2,213 (deposits, withdrawals, settings, sliders, banners, referrals…) |
| `app/Http/Controllers/PlayerApiController.php` | 1,829 |
| `app/Http/Controllers/AgentController.php` | 1,760 |
| `app/Services/SoftApiService.php` | 1,760 (`handleCallback` alone ≈ 720 lines, `:971-1693`) |
| `app/Http/Controllers/ProfileController.php` | 1,363 |
| `app/Services/SmsService.php` | 1,154 |

- **Impact:** Every change is risky to review and test. The callback function mixes parsing, auth, account resolution, balance maths, bet records, live bets and commissions.
- **Fix:** Split incrementally, with no behaviour change: callback parser → authenticator → settlement service. Move the deposit and withdrawal admin actions into their own controllers.
- **Priority:** P2.

## CQ-03 — The same logic duplicated in several places

- **Severity:** MEDIUM — CONFIRMED
- **Examples:**
  - Registration is implemented twice (`PlayerApiController::register` `:955` and `ProfileController::register` `:879`), each with its own bonus logic.
  - Login is implemented twice (`PlayerApiController::login` `:881`, `ProfileController::login` `:810`).
  - Deposit and withdraw submit exist in both `PlayerApiController` and `DepositController` / `WithdrawController`.
  - Agent request verify/store/cancel are exposed under two route prefixes (`routes/web.php:675-682`).
  - About 20 near-identical SPA route closures (`routes/web.php:205-380`).
  - The CSRF-mismatch handler is copied verbatim into `bootstrap/app.php:52-94` and `ValidateCsrfToken.php:374-421`.
  - The callback's bet-record lookup block is repeated 4 times (`SoftApiService.php:1255-1271, 1409-1427`).
- **Impact:** A fix applied in one copy is missed in the other. Example: the registration paths differ in bonus handling and validation.
- **Fix:** Keep one implementation per business action and have the routes share it.
- **Priority:** P2.

## CQ-04 — Dead, broken and legacy code shipped to production

- **Severity:** MEDIUM — CONFIRMED
- **Examples:**
  - `SoftApiService.php:1675`: `class_exists(AffiliateCommissionService::class)` resolves to `App\Services\AffiliateCommissionService`, which does not exist, so the call never runs.
  - Tests reference deleted models (`App\Models\Affiliate`, `App\Models\Clear`) and a missing layout (`layouts/affiliate.blade.php`).
  - The migration seeds a `clears` table and a `clear1` user (`2026_08_07_000001:222-232`).
  - `staging_deploy/` (7.8 MB): a second copy of `app/`, `resources/`, `public/`, `database/`.
  - `scratch/` (88 MB): one-off audit/update scripts plus a Chrome profile.
  - `public/assets/`: 70 historic bundles (34 MB), of which only `index-ClBvvLLN.js` is referenced by `public/index.html`.
  - `frontend/dist/` duplicates the build output.
  - `public/hot` points at `http://[::1]:5173`. Any Blade page using `@vite` (currently only `welcome.blade.php`) would try to load from a dev server.
  - `README.md` is the stock Laravel README.
  - `.phpunit.result.cache` is committed.
- **Fix:** Remove these from the deploy artifact, keeping copies in an archive. Delete `public/hot`.
- **Priority:** P2.

## CQ-05 — Runtime schema introspection on hot paths

- **Severity:** MEDIUM — CONFIRMED
- **Files:** 16 `Schema::hasTable` / `Schema::hasColumn` calls in `app/`, for example `SoftApiService.php:1163, 1171, 1190, 1240`, `Player.php:388`, `AgentController.php:824, 842, 942`.
- **Impact:** Each call queries `information_schema` on MySQL, and these run inside every game callback and top-up. It also signals that the code is unsure which schema it runs on.
- **Fix:** Settle the schema through migrations and remove the checks.
- **Priority:** P2.

## CQ-06 — Silent exception swallowing

- **Severity:** MEDIUM — CONFIRMED
- **Evidence:** 13 empty `catch (...) {}` blocks in `app/`, for example `PlayerApiController.php:636, 810` (`UserPaymentNumber::bindNumber`), `GameCallbackController.php:44`, `AdminAuthController.php:62`.
- **Impact:** Payment-number binding (an anti-fraud control) can fail without any trace.
- **Fix:** At minimum `report($e)`.
- **Priority:** P2.

## CQ-07 — Errors after commit produce misleading responses

- **Severity:** MEDIUM — CONFIRMED (code)
- **File:** `PlayerApiController.php:830-844`
- **Explanation:** After `DB::commit()` the code reads `$user->wallet->balance`. If the wallet relation is null, the exception is caught, `DB::rollBack()` is called with nothing left to roll back, and the player sees "error, try again" **although the withdrawal was created and the balance deducted**.
- **Impact:** Duplicate withdrawal attempts and support disputes.
- **Fix:** Return `$playerLocked->balance`, and move non-critical side effects outside the `try` that reports failure.
- **Priority:** P2.

## CQ-08 — Inconsistent payment-method validation

- **Severity:** MEDIUM — CONFIRMED
- **File:** `PlayerApiController.php:756-764`
- **Explanation:** If `payment_method` does not match an active `WithdrawMethod`, the request still goes through, with `charge = 0` and **no min/max limits**.
- **Fix:** Require `exists:withdraw_methods,name,is_active,1`.
- **Priority:** P2.

## CQ-09 — Float arithmetic on money

- **Severity:** LOW — CONFIRMED
- **Explanation:** Columns are `decimal`, which is good, but all maths uses `(float)` casts plus `round(…, 2)`. Examples: `SoftApiService.php:1316, 1490`, `AgentController.php:837, 868`, `AdminController.php:571`.
- **Impact:** Rounding drift is possible over many operations, and equality checks on floats (`where('amount', $refundAmount)`, `SoftApiService.php:1292`) are fragile.
- **Fix:** Integer paisa, or `bcmath` / `brick/money`.
- **Priority:** P3.

## CQ-10 — Production error history shows real defects

- **Severity:** INFO — CONFIRMED (`storage/logs/laravel.log`)
- **Recurring entries:**
  - `Class "App\Http\Controllers\ReferralCommission" not found` (35)
  - `Route [admin.games.toggle] not defined` on `/www/wwwroot/lak44.com/...` (4)
  - `Call to undefined method IdentitySecurityService::isUserPhoneTaken()` (4; the method exists now)
  - `Column 'phone' cannot be null` (3)
  - `Cannot redeclare User::getUserTypeAttribute()` (3)
- **Note:** Several of these look fixed in the current code, but there is no CI to prevent regressions.

## CQ-11 — Positive observations

- Pessimistic row locks (`lockForUpdate`) inside transactions on most player-balance mutations: withdraw submit, voucher claim, agent top-up, agent request approve/reject, deposit approval, withdrawal status, referral transfer.
- Withdrawal and deposit status machines refuse to leave a non-pending state (`AdminController.php:1022-1024`).
- Cache lock against duplicate agent top-ups (`AgentController.php:757-760`).
- Flash/validation messages are localized, and money-related logs mask phone numbers (`SmsService.php:266, 864`).
