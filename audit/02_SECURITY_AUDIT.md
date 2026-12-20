# 02 — Security Audit

**Project:** LAK44 (Laravel 12 backend + React/Vite player SPA + Blade admin/agent panels)
**Audit date:** 2026-12-03
**Method:** Static review of `app/`, `routes/`, `config/`, `bootstrap/`, `resources/views`, `database/migrations`; existing PHPUnit suite run; targeted proof-of-concept (PoC) tests run **only** against an in-memory SQLite database with all outbound HTTP blocked. No production system was contacted, and no source, config or database was modified.

## Evidence classification

| Tag | Meaning |
|---|---|
| **VERIFIED (PoC)** | Reproduced by an executed test in an isolated in-memory environment |
| **CONFIRMED (code)** | Deterministic from reading the code path; not executed |
| **POTENTIAL** | Depends on server/infra/business facts that could not be checked from the repository |
| **INFO** | Observation, no direct vulnerability |

PoC test files are kept outside the project: `C:\Users\JONI\AppData\Local\Temp\claude\s\133314173122\scratchpad\poc\`.

---

## SEC-01 — Game callback accepts unsigned requests: anyone can credit or debit any player balance

- **Severity:** CRITICAL — **VERIFIED (PoC)**
- **Files:**
  - `app/Services/SoftApiService.php:992-1018` (auth branch), `:994-995` (token computed, never compared)
  - `routes/web.php:384-386` (`/api/game/callback`, `/game/callback`, `/notify`, any HTTP method)
  - `app/Http/Middleware/ValidateCsrfToken.php:358-361` (CSRF exempt), `app/Http/Middleware/MaintenanceMiddleware.php:275` (allowed during maintenance)
- **Technical explanation:** `handleCallback()` computes `$expectedToken` and `$receivedToken` but never compares them. If the body has no `payload` field, the request goes to the "plain callback" branch (`$data = $input`) and is processed as a trusted settlement. There is no IP allow-list and no HMAC. The player is chosen by the caller-supplied `member_account`, which can be a username, phone or numeric ID.
- **Impact:** An unauthenticated attacker can:
  - credit any amount to any account. `action=win` also raises `bet_win_balance`, which is the **withdrawable** balance, so the money can be cashed out.
  - credit "refunds" for bets that never existed.
  - debit other players (`action=bet`).

  This is a direct financial-loss vulnerability.
- **Evidence:** `AuditCallbackPocTest`
  - `POST /api/game/callback {"member_account":"audit_player","action":"win","win_amount":5000}` → `HTTP 200`, balance **100.00 → 5100.00**.
  - `POST /notify {"member_account":"audit_player","action":"refund","refund_amount":777,"serial_number":"NEVER-PLACED-…"}` → `HTTP 200`, balance **100.00 → 877.00**.
  - The project's own test `SecurityHardeningAuditTest::test_fake_postman_unencrypted_callback_is_rejected` **fails** (expects 401, gets 404). The control was intended but is not present.
- **Recommended solution:**
  1. Reject every callback that does not carry a valid signature: `hash_equals($expectedToken, $receivedToken)` at minimum, or better the provider's HMAC or encrypted-payload scheme only.
  2. Restrict callbacks to the provider's published IP ranges, at the web server or in middleware.
  3. Remove the `/notify` and `/game/callback` aliases if the provider does not use them.
  4. Accept only POST.
  5. Reconcile all player balances against provider GGR statements, because this may already have been exploited (check `storage/logs/laravel.log` for "SoftAPI Callback Received" from unexpected IPs).
- **Priority:** P0 — immediately.

## SEC-02 — `APP_DEBUG=true` together with `APP_ENV=production`

- **Severity:** CRITICAL — **CONFIRMED (in delivered `.env`)**; the live server's `.env` must be checked
- **File:** `.env` (lines `APP_ENV`, `APP_DEBUG`)
- **Explanation:** In debug mode Laravel renders full exception pages: stack traces, file paths, SQL with bindings, request headers and cookies. The application already throws many runtime errors in production (514 `production.ERROR` entries in `storage/logs/laravel.log`).
- **Impact:** Leakage of internals and of credentials embedded in SQL or URLs. It also makes exploiting other bugs much easier.
- **Verification:** `grep APP_DEBUG .env` → `true`.
- **Fix:** Set `APP_DEBUG=false` on the server, then run `php artisan config:cache`.
- **Priority:** P0.

## SEC-03 — Game provider API token and secret hard-coded in source

- **Severity:** HIGH — **CONFIRMED (code)**
- **File:** `app/Services/SoftApiService.php:26-27` (`DEFAULT_TOKEN`, `DEFAULT_SECRET`), used as fallbacks at `:43-44`, `:58-59`.
- **Explanation:** Real-looking 32-character credentials are committed in source. They are used whenever the `settings` row is empty. The secret is also the AES key for "encrypted" callbacks, and the AES mode is ECB (`:81`, `:112`).
- **Impact:** Anyone holding the source (developers, past contractors, the `staging_deploy/` copy) can call the provider API as the operator and forge encrypted callbacks.
- **Fix:** Rotate the credentials with the provider. Remove the defaults and fail closed if they are not configured. Load them from `.env` or encrypted settings.
- **Priority:** P0 (rotate), P1 (code).

## SEC-04 — Stored XSS in the admin panel through a player-controlled username

- **Severity:** HIGH — **VERIFIED (PoC)**
- **Files:**
  - `resources/views/layouts/admin.blade.php:424, 433, 442`: `text: "{!! addslashes(session('success')) !!}"` inside `<script>`
  - same pattern in `resources/views/layouts/app.blade.php:3209, 3222, 3235, 3248`
  - `app/Http/Controllers/PlayerApiController.php:959`: username rule `required|string|max:50` with no character restriction
  - flash messages that embed the username: `app/Http/Controllers/AdminUserController.php:252, 336, 446, 467`
- **Explanation:** `addslashes` does not stop `</script>` from closing the script block. A player registers with the username `zz</script><script>…</script>`. When an admin edits, bans or adjusts that player, the flash message is printed raw into the admin page's script block.
- **Impact:** JavaScript runs in a super-admin session. The attacker can then approve withdrawals, adjust balances or create staff.
- **Evidence:** `AuditXssPocTest`: registration returned `HTTP 200` with the username stored verbatim. After `POST /admin/users/{id}/balance` the admin page HTML contained the raw payload (`raw payload in admin HTML: YES`).
- **Fix:**
  1. Render flash messages with `@json(session('success'))` (or `{{ }}` in the HTML) and never `{!! addslashes() !!}`.
  2. Restrict usernames to `alpha_dash`, as the referral module already does.
  3. Audit existing usernames for `<`, `>`, `"` and `'`.
- **Priority:** P0.

## SEC-05 — Uploads saved with the client-supplied extension inside the public web root

- **Severity:** HIGH — **VERIFIED (PoC)** for HTML; RCE is **POTENTIAL**
- **Files (all use `getClientOriginalExtension()` and `move(public_path(...))`):**
  - `PlayerApiController.php:602` (player deposit screenshot, any logged-in player)
  - `DepositController.php:100`
  - `ProfileController.php:1263` (avatar)
  - `AgentController.php:528`
  - `MediaController.php:34` (also allows **SVG**, `:29`)
  - `AdminController.php:698, 756, 1153, 1200, 1426, 1456, 1466, 1476, 1631, 1676, 1732, 1773`
  - `AdminCategoryController.php:62, 112`, `AdminGameController.php:121, 219`, `AdminProviderController.php:73, 138`, `AdminNotificationController.php:80, 227`
- **Explanation:** Laravel's `image`/`mimes` rules check the file's *content*, and block only `php*`/`phtml`/`phar` extensions. The file is then saved under the name the client chose. A valid PNG with appended HTML/JS named `x.html` passes validation and is served from the site's own origin as `text/html`.
- **Impact:** Same-origin stored XSS. A deposit screenshot link opened by an admin runs script in the admin session. If the web server maps other extensions to PHP (`.pht`, `.php56`, `.htaccess`-enabled Apache), this becomes remote code execution.
- **Evidence:** `AuditUploadPocTest` (`public_path` redirected to the scratch folder): `POST /api/player/deposit/submit` with `proof.html` (PNG + `<script>`) → `HTTP 200`, stored as `uploads/deposits/1796303314_6b1169d21da0d.html`.
- **Fix:**
  1. Derive the extension from `$file->guessExtension()` / `extension()` and keep a strict allow-list (`jpg`, `png`, `webp`).
  2. Store user uploads on a non-public disk and serve them through a controller with `Content-Disposition: attachment` / `X-Content-Type-Options: nosniff`.
  3. Drop SVG from the media manager.
  4. Disable script execution in `public/uploads` and `public/storage` at the web server.
- **Priority:** P0.

## SEC-06 — Staff privilege escalation through impersonation and role management

- **Severity:** HIGH — **CONFIRMED (code)**
- **Files:**
  - `app/Http/Controllers/AdminStaffController.php:221-242` (`loginAs`: no check that the target's privileges are ≤ the actor's)
  - `:68-87` (any `manage_staff` holder can assign the `super-admin` role)
  - `app/Models/Admin.php:48-56` (`isSuperAdmin()` is true for any account whose username is `admin`)
  - `routes/web.php:621`
- **Explanation:** Any staff member with `manage_staff` can log in as the super admin, or create a new super-admin. The `ActivityLog` entry records the *target's* id, not the impersonator's (`:232-239`), so the action cannot be attributed.
- **Impact:** A low-privilege staff account can take full control of the platform's finances.
- **Fix:** Allow impersonation and super-admin assignment only by super-admins. Never allow impersonating an equal or higher role. Log the actor id. Remove the username-based super-admin rule.
- **Priority:** P1.

## SEC-07 — Agent can debit any player's wallet without the player's authorization

- **Severity:** HIGH — **CONFIRMED (code)**; runtime PoC was blocked by a foreign-key error in the test SQLite schema
- **File:** `app/Http/Controllers/AgentController.php:714-717` (accepts `type=withdraw` for any `target_user`), `:914-940` (debits the player, credits the agent's balance **and** commission)
- **Explanation:** `POST /agent/transaction` with `type=withdraw&target_user=<any username/phone/ID>&amount=N` deducts N from that player and credits the agent. There is no player PIN, OTP, pending request or ownership check.
- **Impact:** A malicious or compromised agent account can drain arbitrary players and earn commission on it.
- **Evidence:** Code path read end to end. `AuditAgentPocTest` reached the transaction block and failed only on an FK constraint in the test schema; the response also leaked the raw `SQLSTATE` text (see SEC-12).
- **Fix:** Confirm the business requirement. If player cashout through an agent is required, route it only through the existing player-initiated `PlayerAgentRequest` flow and disable `type=withdraw` in `processTransaction`.
- **Priority:** P1.

## SEC-08 — Callback account resolution is ambiguous: one player's game results can land on another's wallet

- **Severity:** HIGH — **CONFIRMED (code)**
- **Files:**
  - `app/Services/SoftApiService.php:1163-1174`: resolves by `username = X OR phone = X`, then by numeric id
  - launch sends `user_id` = `users.id` (`SoftApiService.php:~273`)
  - player registration allows numeric usernames (`PlayerApiController.php:959`)
- **Explanation:** Player B registers username `57` (= player A's `users.id`) and launches a game once, which creates a `users` row with username `57`. From then on, every provider callback for `member_account=57` matches B's row first, so A's wins and losses go to B. Using another player's phone number as a username causes the same collision.
- **Fix:** Send an opaque, unique, immutable `member_account` (for example `player_id`) and resolve it by exactly one column. Forbid usernames that are purely numeric or phone-shaped.
- **Priority:** P1.

## SEC-09 — No brute-force protection on admin and agent login; weak seeded default credentials

- **Severity:** HIGH — **CONFIRMED (code)**; whether the defaults are still active in production is **POTENTIAL**
- **Files:**
  - `routes/web.php:395, 402` (no `throttle`)
  - `app/Http/Controllers/AdminAuthController.php:20-54`, `AgentAuthController.php:111-154` (no lockout, no 2FA for admins)
  - `database/migrations/2026_08_07_000001_create_separate_module_tables.php:180-232` seeds `admin`, `agent1`, `player1` with a short numeric password (agent with ৳5,000, player with ৳1,000)
  - `database/seeders/DatabaseSeeder.php:101` (`INITIAL_ADMIN_PASSWORD` fallback `admin123`)
- **Impact:** Unlimited online guessing of admin and agent passwords. Because `admin` is automatically super-admin, a default password means full compromise.
- **Fix:** Add `throttle:5,1` plus a username+IP `RateLimiter`. Add TOTP for admin and agent accounts (the `TotpService` already exists). Verify on the server that `admin`, `agent1` and `player1` were removed or re-passworded.
- **Priority:** P0 (verify defaults), P1 (throttle and 2FA).

## SEC-10 — Sensitive data stored in the project tree

- **Severity:** HIGH — **CONFIRMED** (files present; contents were not printed)
- **Files:**

  | Path | Contents |
  |---|---|
  | `database/backups/*.sql` | 225 MB full DB dumps |
  | `storage/backups/financial_tables_backup_*.sql` | financial tables dump |
  | `database/database.sqlite` | 7.5 MB database |
  | `storage/app/firebase-service-account.json` | Google service-account key |
  | `cookies.txt` | captured `lak44_session` and `XSRF-TOKEN` cookies |
  | `scratch/chrome_temp_profile/` | browser profile, may hold logged-in sessions |
  | `storage/logs/laravel.log` | 73 MB; **6 log lines contain a full Telegram bot-token URL** |
  | `.env` | in the delivered archive |

- **Impact:** Anyone receiving a copy of the folder, or reaching it through a mis-set document root, gets player PII, password hashes, financial history and cloud credentials.
- **Fix:**
  1. Move backups off the application host, encrypted.
  2. Delete `cookies.txt`, `scratch/chrome_temp_profile`, `staging_deploy/` and the dumps from the deploy tree.
  3. Rotate the Telegram bot token and the Firebase service-account key.
  4. Redact secrets from logs (Guzzle exceptions include the request URL).
  5. Confirm the web server's document root is `public/` only.
- **Priority:** P0 (rotate), P1 (cleanup).

## SEC-11 — CSRF protection disabled for every `/api/*` route that uses session cookies

- **Severity:** MEDIUM — **CONFIRMED (code)**; mitigated by the `SameSite=Lax` default
- **Files:** `app/Http/Middleware/ValidateCsrfToken.php:354-363` (`'api/*'`, `'agent/verify'`, `'applet/verify-agent'`); `config/session.php:202`
- **Explanation:** State-changing player endpoints authenticate with the web session but skip CSRF: `api/player/withdraw/submit`, `deposit/submit`, `2fa/disable`, `voucher/claim`, `vip-cashback/claim`, `free-spin/spin`, `login`, `logout`. Protection currently depends entirely on the browser enforcing `SameSite=Lax`, which can be bypassed from any same-site subdomain or by a misconfiguration (`SESSION_SAME_SITE=none`).
- **Fix:** Remove `api/*` from `$except`. The SPA already receives the token (`routes/web.php:185`), so send it as an `X-CSRF-TOKEN` header. Keep only the provider callback exempt, and protect that with a signature (SEC-01).
- **Priority:** P1.

## SEC-12 — Internal exception messages returned to clients

- **Severity:** MEDIUM — **VERIFIED (PoC)**
- **Files:**
  - `AgentController.php` (transaction catch), `AdminController.php:659, 1119`, `AdminAgentController.php:192, 258, 410, 460, 672`
  - `ReferralApiController.php:476`
  - `SoftApiService.php:1691` (`'Database error: ' . $e->getMessage()` returned to the provider)
- **Evidence:** The agent PoC response contained `SQLSTATE[23000]: Integrity constraint violation…`.
- **Fix:** Log the exception and return a generic message with a correlation id.
- **Priority:** P2.

## SEC-13 — Broken CAPTCHA and automatic registration bonus (bonus farming)

- **Severity:** MEDIUM — **VERIFIED (PoC)**
- **Files:**
  - `PlayerApiController.php:867-875`: `GET /api/player/captcha` returns `{"captcha":"220043"}`, i.e. the answer
  - `:975-980`: the captcha is optional
  - `:1075-1130`: welcome bonus (default ৳50) credited automatically
  - `:982`: SMS verification off by default
- **Impact:** Scripted mass registration (5/min per IP, unlimited with rotating IPs, see SEC-15) collects welcome bonuses, referral credit and free spins.
- **Fix:** Use a real challenge (Turnstile or hCaptcha). Require phone OTP before any bonus is credited. Add device and IP velocity rules.
- **Priority:** P1.

## SEC-14 — Impersonation and logout routes accept GET

- **Severity:** MEDIUM — **CONFIRMED (code)**
- **Files:**
  - `routes/web.php:545, 564, 621`: `Route::match(['GET','POST'], …/login-as)`
  - `:245, 396, 403`: `Route::any(…/logout)`
- **Impact:** An `<img src="/admin/users/123/login-as">` on any page an admin opens switches their session (login CSRF / session confusion). Forced logout is a nuisance.
- **Fix:** POST only, behind CSRF, with a confirmation step.
- **Priority:** P2.

## SEC-15 — `trustProxies(at: '*')`: client IP can be spoofed

- **Severity:** MEDIUM — **POTENTIAL** (depends on whether the origin server is reachable directly)
- **File:** `bootstrap/app.php:17`
- **Impact:** If requests can reach PHP without passing a trusted proxy, `X-Forwarded-For` is trusted. That defeats IP throttles (login, OTP, register), OTP per-IP limits and `last_login_ip` / audit IPs.
- **Fix:** Trust only the actual proxy or CDN ranges.
- **Priority:** P2.

## SEC-16 — Weak Content-Security-Policy, no HSTS, unpinned third-party scripts in the admin panel

- **Severity:** MEDIUM — **CONFIRMED (code)**
- **Files:**
  - `app/Http/Middleware/SecurityHeaders.php:333`: `default-src 'self' 'unsafe-inline' 'unsafe-eval' https: data:` allows script from any HTTPS origin
  - no `Strict-Transport-Security`
  - `resources/views/layouts/admin.blade.php:20` loads `cdn.tailwindcss.com` (play CDN), `cdn.jsdelivr.net/npm/alpinejs@3.x.x`, `chart.js` (unversioned), all without `integrity=`
- **Impact:** The CSP provides no XSS mitigation. A compromised CDN package gains admin-panel code execution.
- **Fix:** Pin versions with SRI, or self-host. Use a nonce-based CSP. Add `Strict-Transport-Security: max-age=31536000; includeSubDomains`.
- **Priority:** P2.

## SEC-17 — 2FA login challenge is not invalidated after failed attempts

- **Severity:** LOW — **CONFIRMED (code)**
- **File:** `app/Http/Controllers/PlayerSecurityController.php:606-629`
- **Explanation:** The challenge token stays valid for 5 minutes regardless of wrong codes; the only limit is `throttle:10,1` per IP (spoofable, SEC-15).
- **Fix:** Count failures per challenge and destroy it after 5.
- **Priority:** P3.

## SEC-18 — Long sessions and no admin re-authentication

- **Severity:** LOW — **CONFIRMED (config)**
- **Files:** `.env` `SESSION_LIFETIME=1440`, `SESSION_ENCRYPT=false`; admin login uses "remember me".
- **Fix:** Admin/agent idle timeout of 30 minutes or less. Require password confirmation for balance adjustments and withdrawal approval.
- **Priority:** P3.

## SEC-19 — Admin-controlled raw HTML (category icons)

- **Severity:** LOW — **CONFIRMED (code)**
- **Files:** `resources/views/admin/categories/index.blade.php:99`, `home.blade.php:575, 647, 793`, `layouts/app.blade.php:3415`, `games/provider_page.blade.php:16` (`{!! $category->icon !!}`)
- **Impact:** A staff member with `manage_categories` can plant script for super-admins and players.
- **Fix:** Store an icon class name only, or sanitize.
- **Priority:** P3.

## Areas reviewed with no issue found

- **SQL injection:** no user input concatenated into raw SQL. Every `DB::raw` / `whereRaw` use is a constant expression; Eloquent bindings are used throughout. INFO.
- **OTP:** `random_int`, stored hashed, attempt counter, expiry, single-use tokens (`OtpVerificationService.php:136-147, 254, 292-307`). Good.
- **Password-reset flow:** anti-enumeration response present (`PlayerSecurityController.php:184-190`). Good.
- **2FA secrets** encrypted at rest; **security PIN** hashed (`Player.php:72-74`). Good.
- **Referral transfer:** row locks inside a transaction (`ReferralCommissionService.php:327-356`). Good.
- **Language switch:** allow-list (`HomeController.php:189`). No open redirect beyond `back()`.
- **Firebase web config in the frontend:** public by design. INFO.
- **SSRF:** outbound URLs (SMS, Telegram, provider) come from admin settings, not from player input. Admin-only, LOW. INFO.
