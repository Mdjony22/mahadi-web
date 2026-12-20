# 10 — Remediation Log (2026-12-03)

The fixes below are applied **in this project copy only**. Nothing has been deployed: the live server needs these files deployed, plus the manual steps listed at the end.

## Fixed

| Finding | Change | Files |
|---|---|---|
| **SEC-01** Unsigned callback | A plain (unencrypted) callback is now rejected with HTTP 401 unless it carries the secret callback token (`hash_equals`). That token is already embedded in the callback URL sent to the provider at launch (`?token=…`). Encrypted (`payload`) callbacks keep working. The internal DB error text is no longer returned to the caller. | `app/Services/SoftApiService.php` |
| **SEC-02** Debug on | `APP_DEBUG=false` | `.env` (local copy) |
| **SEC-04** Admin XSS | Flash and validation messages rendered with `@json(...)` (escapes `</script>`) instead of `{!! addslashes() !!}`. New usernames for players, agents and staff must be `alpha_dash:ascii` and not purely numeric. | `resources/views/layouts/admin.blade.php`, `resources/views/layouts/app.blade.php`, `PlayerApiController`, `ProfileController`, `AdminUserController`, `AdminAgentController`, `AdminStaffController` |
| **SEC-05** Upload extension | New `App\Support\SafeUpload::imageExtension()` derives the extension from the file's detected content and allows only jpg/png/gif/webp/bmp/ico. Applied to all 26 upload sites, including the previously **unvalidated** logo/favicon/popup/push uploads. SVG removed from the media manager. | `app/Support/SafeUpload.php` + 10 controllers |
| **SEC-06** Staff escalation | Only super-admins may impersonate (never another super-admin), create or grant super-admin, or edit/suspend/delete a super-admin. Non-super staff cannot change their own role. The impersonation log now records the real actor. | `AdminStaffController.php` |
| **SEC-08** (partial) | Numeric usernames are blocked for new accounts, which closes new `member_account` collisions | same as SEC-04 |
| **SEC-09** (partial) | `throttle:5,1` on admin and agent login; `throttle:10,1` on legacy `/profile/login` | `routes/web.php` |
| **DB-01** Retention | `logs:cleanup` no longer deletes `bet_records` or `admin_audit_logs` | `CleanupOldLogsCommand.php`, `tests/Feature/LogCleanupCommandTest.php` (expectation updated) |
| **DB-03** Lost updates | `lockForUpdate()` on the player row in deposit approval and withdrawal refund, and on the agent row in admin agent-balance adjustment | `AdminController.php`, `AdminAgentController.php` |

## Verification

- New regression suite `tests/Feature/Security/AuditRemediationTest.php` (13 tests): all pass.
- The previously failing `SecurityHardeningAuditTest::test_fake_postman_unencrypted_callback_is_rejected` now passes.
- Full suite: **340 tests, 236 pass, 53 failures, 51 errors**, compared with 327 / 222 / 54 / 51 before. No new failure; every remaining failure is pre-existing (outdated fixtures, see 07).
- Test environment: in-memory SQLite with outbound HTTP blocked. Test runs appended `testing.*` lines to `storage/logs/laravel.log` and wrote compiled views to `storage/framework/views`.

## Deployment notes and risks

1. **Callback token.** After deploying, watch `laravel.log` for `SoftAPI Callback Rejected: missing or invalid callback token`. If legitimate provider callbacks are rejected (for example because the provider uses a callback URL saved on the account without `?token=`), the fix is **not** to relax the check: either set the account callback URL to include `?token=<value>`, or enable `enc=1` (encrypted notify) with the provider. The token value is `SoftApiService::getCallbackToken()`; it changes if the API token or secret is rotated.
2. **Existing usernames** that contain `<`, `>` or quotes, or that are purely numeric, are not changed. Review them:
   ```sql
   SELECT id, username FROM players WHERE username REGEXP '[^A-Za-z0-9_-]' OR username REGEXP '^[0-9]+$';
   ```
3. **SVG** can no longer be uploaded to the media manager or as logos.
4. **Favicon uploads** must be a real ICO/PNG/etc. image (content is checked).

## Not yet fixed (need a decision, provider access or server access)

| Finding | Why not done here |
|---|---|
| ~~SEC-03~~ | Fixed in phase 2 (rotation still required) |
| ~~SEC-07~~ | Fixed in phase 2 |
| SEC-08 full fix | Change `member_account` to an immutable unique id. This requires provider-side session continuity testing |
| SEC-09 staff 2FA; default accounts | Needs a UI flow; the default `admin`/`agent1`/`player1` must be checked on the live DB |
| SEC-10 secrets/dumps in the tree; secret rotation | Deleting client files and rotating keys needs your approval and provider/server access |
| ~~SEC-11~~ | Fixed in phase 2 |
| SEC-12 other raw-exception responses, SEC-13 captcha, SEC-14 GET login-as, SEC-15…19 | Phase 2 |
| ~~DB-02~~ | Fixed in phase 2 (deposit transaction_id) |
| Server: document root, PHP execution in uploads, live `.env` `APP_DEBUG=false`, `config:cache` | Server access |

---

# Phase 2 (same day, after "fix all")

## Fixed in phase 2

| Finding | Change | Files |
|---|---|---|
| **SEC-03** Hard-coded provider credentials | `DEFAULT_TOKEN` / `DEFAULT_SECRET` constants removed. The fallback now reads `config('services.softapi.*')` ← `SOFTAPI_TOKEN` / `SOFTAPI_SECRET` in `.env` (the current values were moved there by script, never printed). The real values were also removed from 4 test files (replaced by dummies), from an admin form placeholder and from `API Docs.html`. | `SoftApiService.php`, `AdminGameController.php`, `config/services.php`, `.env`, `.env.example`, `resources/views/admin/games/index.blade.php`, tests |
| **SEC-07** Agent direct cashout | `processTransaction` with `type=withdraw` returns 403 unless admin enables **Direct Agent Cashout** (new option in Agents → Commission Settings, default **disabled**). Players still cash out through the player-initiated agent withdraw request. | `AgentController.php`, `AdminAgentController.php`, `resources/views/admin/agents.blade.php` |
| **SEC-08** Callback account resolution | A numeric `member_account` (the `users.id` sent at launch) is resolved **by ID first**; username, then phone, are only a fallback. Another account can no longer capture a settlement through a matching phone/username. | `SoftApiService.php` |
| **SEC-10** Sensitive leftovers in the tree | **Moved (not deleted)** to `D:\lak44-audit-quarantine-20261203\` (1,584 files, ~332 MB): `database/backups`, `storage/backups`, `database/database.sqlite`, `cookies.txt`, `scratch/`, `staging_deploy/`, `public/hot`, `.phpunit.result.cache`. Telegram bot token redacted from 6 lines of `storage/logs/laravel.log`, and from future HTTP-error log lines. | `TelegramService.php` |
| **SEC-11** CSRF on `/api/player/*` | CSRF exemptions reduced to the provider callback routes only. Every SPA/Blade caller already sends `X-CSRF-TOKEN` (verified in source and in the built bundle). | `app/Http/Middleware/ValidateCsrfToken.php` |
| **SEC-12** Raw exception text in responses | New `App\Support\SafeError::message()`: DB, PDO and PHP-engine errors are logged and replaced by a generic message; deliberate business exceptions pass through. Applied to 22 response sites in 11 controllers, including the agent transaction that leaked `SQLSTATE`. | `app/Support/SafeError.php` + controllers |
| **SEC-14** GET impersonation | User, agent and staff `login-as` routes are POST-only; the staff "Login As" link is now a CSRF form (same look). | `routes/web.php`, `resources/views/admin/staff/index.blade.php` |
| **SEC-16** Headers | `Strict-Transport-Security: max-age=31536000` on HTTPS responses; `X-XSS-Protection: 0`. | `SecurityHeaders.php` |
| **SEC-17** 2FA brute force | A login 2FA challenge is destroyed after 5 wrong codes (on top of the existing route throttle). | `PlayerSecurityController.php` |
| **SEC-18** Admin session idle | Admin panel logs out after 60 min idle (`ADMIN_IDLE_TIMEOUT_MINUTES`, 0 = off; `config/session.php`). | `AdminAccessMiddleware.php`, `AdminAuthController.php` |
| **SEC-19** Category icon XSS | New `App\Support\IconSanitizer` (DOM allow-list: `<i>`/`<span>`/SVG shapes, safe attributes only). Applied in the `GameCategory::icon` accessor, which covers Blade and the React SPA JSON, and at the 6 Blade sites. Existing Font Awesome, SVG and emoji icons render unchanged. | `app/Support/IconSanitizer.php`, `GameCategory.php`, 4 views |
| **DB-02** Duplicate deposits | Migration adds a unique index on `deposit_requests.transaction_id`. If duplicates already exist it **skips** (does not block the deploy) and logs them. `bet_records.serial_number` was deliberately **not** made unique, because a bet and its win can share a provider serial. | `database/migrations/2026_12_03_000001_…` |
| **CQ-07** Wrong post-commit balance | API withdraw returns the locked player balance; a successful withdrawal can no longer be reported as an error. | `PlayerApiController.php` |
| **CQ-08** Withdraw method bypass | API and web withdraw require an existing active `WithdrawMethod`, so min/max limits and charges always apply. | `PlayerApiController.php`, `WithdrawController.php` |
| **Logging** | `LOG_STACK=daily`, `LOG_DAILY_DAYS=14`. | `.env` |

## Phase 2 verification

- `tests/Feature/Security/AuditRemediationPhase2Test.php`: 10 new tests. Together with the 13 from phase 1, **23/23 pass**.
- Full suite: **350 tests, 53 failures, 51 errors**. That is exactly the same set of pre-existing failures as before phase 2 (compared by test name): **0 new failures**.
- `IconSanitizer` was also checked by hand against the real stored icon formats and against XSS payloads (`onerror`, `<script>`, `javascript:`, `</div>` breakout).
- Not verified here: a browser session against a running server, real provider callbacks, and MySQL execution of the new migration (it ran on SQLite in tests).

## Required manual steps before and after deploying

1. **Rotate the provider token and secret** at the provider. The old ones were committed in source code and in backups. Save the new ones in Admin → Games → API settings, and/or `SOFTAPI_TOKEN` / `SOFTAPI_SECRET` in the live `.env`. Then update the callback URL token, which changes with them (see note 1 above).
2. **Rotate the Telegram bot token** (it was in logs), the DB password and anything else that was in the quarantined backups and `.env`, then run `php artisan config:cache`.
3. Copy the new `.env` keys to the live server: `SOFTAPI_TOKEN`, `SOFTAPI_SECRET`, `LOG_STACK=daily`, `LOG_DAILY_DAYS=14` and optionally `ADMIN_IDLE_TIMEOUT_MINUTES`.
4. Run `php artisan migrate`, then check `laravel.log` for the "duplicate transaction IDs" warning.
5. Delete `D:\lak44-audit-quarantine-20261203\` yourself once you no longer need it. **Never upload it.**
6. Agents can no longer deduct player balance directly. If the business needs this, an admin can re-enable it in Commission Settings (not recommended).
7. Admins idle for more than 60 minutes must log in again.

## Still not fixed (cannot be done safely from here)

| Item | Reason |
|---|---|
| Key rotation (provider, Telegram, DB, Firebase) | Needs provider and server accounts |
| Live server checks: document root, PHP execution in `uploads/`, live `APP_DEBUG`, `config:cache`, default accounts `admin`/`agent1`/`player1` | Needs server/DB access |
| SEC-09 staff 2FA | A new feature (UI + enrolment flow), not a fix |
| SEC-13 real captcha | Needs Turnstile/hCaptcha site keys |
| `trustProxies` | Needs the real proxy/CDN IPs; a wrong value would put every visitor behind one IP for throttling |
| CSP tightening and SRI for CDN assets | Needs a running browser to test, plus vendoring the CDN assets; high risk of breaking the UI |
| SEC-08 immutable `member_account` | Mostly mitigated by ID-first resolution; changing the launch identifier needs provider session-continuity testing |
| CQ-01/02/03 (large controllers, duplicated balance stores), PERF-*, DB-04 (FKs), DB-06 (encrypt settings) | Large refactors or data migrations, outside "smallest correct change" |
