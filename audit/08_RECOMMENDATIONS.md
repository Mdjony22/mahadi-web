# 08 — Recommendations & Remediation Roadmap

All items below are **proposals**. Nothing has been changed. Each fix should be implemented on staging with a regression test first, then deployed with a DB backup taken immediately before.

## Phase 0 — Emergency containment (within 24 hours, mostly configuration)

| # | Action | Fixes | Effort |
|---|---|---|---|
| 0.1 | Set `APP_DEBUG=false` on the server and run `php artisan config:cache` | SEC-02 | 5 min |
| 0.2 | Block unsigned game callbacks. Quick option: web-server allow-list of the provider's callback IPs on `/api/game/callback`, `/game/callback`, `/notify`. Proper option: enforce signature/encrypted payload in code (1.1) | SEC-01 | 30 min (IP rule) |
| 0.3 | Check whether SEC-01 has been exploited: review `laravel.log` "SoftAPI Callback Received" lines and source IPs, compare provider GGR reports with platform win/loss, look for players with large `bet_win_balance` and no matching provider rounds. **Freeze pending withdrawals that look anomalous** | SEC-01 | hours |
| 0.4 | Rotate the game provider token/secret, Telegram bot token, Firebase service-account key and DB password | SEC-03, SEC-10, CFG-02 | 1–2 h |
| 0.5 | Confirm the default `admin` / `agent1` / `player1` accounts are gone or re-passworded. Force strong passwords for all staff | SEC-09, DB-05 | 30 min |
| 0.6 | Stop the hourly deletion of `bet_records` and `admin_audit_logs` (edit the schedule or disable `logs:cleanup` temporarily) | DB-01 | 15 min |
| 0.7 | Confirm the document root is `public/`, and disable PHP execution in `public/uploads`, `public/storage`, `public/apk` | CFG-07, SEC-05 | 30 min |
| 0.8 | Move `database/backups`, `storage/backups`, `cookies.txt`, `scratch/`, `staging_deploy/` off the server | SEC-10 | 30 min |

## Phase 1 — Critical code fixes (week 1)

| # | Action | Fixes |
|---|---|---|
| 1.1 | `SoftApiService::handleCallback`: fail closed unless (a) the encrypted payload decrypts with the configured secret, or (b) `hash_equals(expected, received)` / HMAC passes. Remove `DEFAULT_TOKEN` / `DEFAULT_SECRET`. Accept POST only. Keep the existing `SecurityHardeningAuditTest` green | SEC-01, SEC-03 |
| 1.2 | Flash messages: replace `{!! addslashes(session(...)) !!}` with `@json(session(...))` in `layouts/admin.blade.php` and `layouts/app.blade.php`. Restrict new usernames to `alpha_dash` and not purely numeric. Report existing unsafe usernames to the client | SEC-04, SEC-08 |
| 1.3 | Upload helper: one shared function using `guessExtension()` plus an allow-list, a random name, and (preferably) a private disk. Remove SVG from the media manager | SEC-05 |
| 1.4 | Restrict staff `loginAs` and super-admin role assignment to super-admins. Log the actor id. Drop `username === 'admin'` as super-admin. Make impersonation POST-only | SEC-06, SEC-14 |
| 1.5 | Disable `type=withdraw` in `AgentController::processTransaction`, or require a player-initiated request/OTP (business decision) | SEC-07 |
| 1.6 | `throttle` and a lockout on `/admin/login` and `/agent/login`. TOTP 2FA for staff (reuse `TotpService`) | SEC-09 |
| 1.7 | Lock player and agent rows (`lockForUpdate`) in deposit approval, withdrawal refund and agent balance adjust | DB-03 |
| 1.8 | Unique indexes on `deposit_requests.transaction_id` and `bet_records.serial_number`, after a duplicate check | DB-02 |

## Phase 2 — Hardening (weeks 2–4)

- Remove `api/*` from the CSRF exceptions and send `X-CSRF-TOKEN` from the SPA (SEC-11).
- Generic error messages to clients, with full details in the log (SEC-12).
- Real CAPTCHA, phone OTP before any bonus, velocity limits (SEC-13).
- Trust only real proxy IPs (SEC-15).
- Nonce-based CSP, HSTS, pinned and SRI'd or self-hosted admin scripts (SEC-16).
- Per-challenge 2FA failure limit (SEC-17); shorter staff sessions and re-auth for money actions (SEC-18).
- Encrypt secrets in `settings` (DB-06).
- Redis for cache, session and locks; queued notifications (PERF-01/03, DB-07).
- Daily log rotation, secret redaction, error tracking and alerting (CFG-10).
- Automated off-host encrypted backups and a restore drill (DB-08).
- Run `composer audit` and `npm audit` (both root and `frontend/`) and patch.

## Phase 3 — Structural (1–3 months)

- A single balance source of truth (`players`) and an append-only ledger; retire balance writes to `users` and `wallets` (CQ-01).
- Split the god classes; de-duplicate the register, login and deposit paths (CQ-02/03).
- Remove dead code, stale bundles, `public/hot` and runtime `Schema::` checks (CQ-04/05).
- Money as integers or bcmath (CQ-09).
- Repair the test suite: update fixtures to the current schema and delete tests for removed modules. Add the audit PoCs as permanent regression tests. Add CI (lint, tests, `composer audit`) that blocks deploys on failure.
- An archive strategy for `bet_records` instead of deletion.

## Estimated priority summary

| Priority | Items |
|---|---|
| **P0** | SEC-01, SEC-02, SEC-03 (rotation), SEC-04, SEC-05, SEC-09 (defaults), SEC-10 (rotation), DB-01, DB-05, CFG-07 |
| **P1** | SEC-06, SEC-07, SEC-08, SEC-09 (throttle/2FA), SEC-11, SEC-13, DB-02, DB-03, DB-08, CQ-01 |
| **P2** | SEC-12, SEC-14, SEC-15, SEC-16, DB-04, DB-06, DB-07, PERF-01/02/03, CFG-08, CFG-10, CQ-02…08 |
| **P3** | SEC-17, SEC-18, SEC-19, PERF-04/05/06, CQ-09, CFG-09 |
