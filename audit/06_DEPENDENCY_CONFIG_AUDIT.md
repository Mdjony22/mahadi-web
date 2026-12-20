# 06 — Dependency & Configuration Audit

## Runtime and framework versions (from `composer.lock` / `package.json`)

| Component | Version | Note |
|---|---|---|
| PHP requirement | ^8.2 (local CLI used for tests: 8.4.27) | Production PHP version: verify |
| laravel/framework | v12.64.0 | Current major |
| symfony/http-foundation / http-kernel | v7.4.15 | |
| guzzlehttp/guzzle / psr7 | 7.15.2 / 2.13.0 | |
| league/commonmark | 2.8.3 | |
| monolog/monolog | 3.10.0 | |
| bacon/bacon-qr-code | v3.1.1 | Constraint `"*"`: unpinned |
| Root Vite | 7.3.6 (node_modules) | Root build is only used for `welcome.blade.php` |
| Frontend | react 19.2.x, react-router-dom 7.18.x, vite ^8.3, sweetalert2 11.26, qrcode 1.5 | |
| axios (root dev) | 1.20.0 | |

**Not verified:** a CVE scan. `composer audit` and `npm audit` need network access to package registries and were deliberately **not run**. Run both before remediation (see 08_RECOMMENDATIONS).

---

## CFG-01 — Debug enabled in production `.env`

- **Severity:** CRITICAL. See SEC-02. `APP_ENV=production`, `APP_DEBUG=true`.

## CFG-02 — `.env` and secrets in the delivered project

- **Severity:** HIGH — CONFIRMED
- **Explanation:** `.env` (with `APP_KEY` and DB credentials), `storage/app/firebase-service-account.json` and `cookies.txt` are all present in the project folder. `.gitignore` excludes `.env`, but there is no git repository here, so the protection does not apply to this archive. `APP_KEY` encrypts sessions and the encrypted 2FA secrets; if the archive has been shared, treat it as exposed.
- **Fix:** Rotate `APP_KEY` (plan this: it invalidates sessions and needs re-encryption of `two_factor_secret`), the DB password, the Firebase key and the Telegram token. Distribute `.env.example` only.
- **Priority:** P0/P1.

## CFG-03 — Hard-coded provider credentials

- **Severity:** HIGH. See SEC-03.

## CFG-04 — Trusting all proxies

- **Severity:** MEDIUM. See SEC-15 (`bootstrap/app.php:17`).

## CFG-05 — Security headers and CSP

- **Severity:** MEDIUM. See SEC-16 (`app/Http/Middleware/SecurityHeaders.php`). `X-XSS-Protection` is deprecated; HSTS is missing.

## CFG-06 — Session configuration

- **Severity:** LOW — CONFIRMED
- `SESSION_LIFETIME=1440`, `SESSION_ENCRYPT=false`, `SESSION_SECURE_COOKIE=true` (good), `http_only` true (good), `same_site=lax` (good, and currently the only CSRF defence for `/api/*`).
- **Fix:** Shorter lifetime for staff panels; consider `SESSION_ENCRYPT=true`.

## CFG-07 — Web server / PHP

- **Severity:** MEDIUM — POTENTIAL
- **Evidence:**
  - `public/.user.ini` sets `open_basedir=/www/wwwroot/lak44-main-file/:/tmp/`.
  - Logs reference `/www/wwwroot/lak44.com/`. Two different deploy paths exist (aaPanel/BT layout).
  - `public/.htaccess` is the stock Laravel file with `-Indexes` (good).
  - `public/.well-known/acme-challenge/<token>` is a leftover ACME file.
- **Verify on the server:**
  1. The document root is `.../public`, not the project root. Otherwise `.env`, `database/backups/*.sql` and `storage/` are downloadable.
  2. PHP is not executed in `public/uploads`, `public/storage` or `public/apk`.
  3. Which `open_basedir` path is actually active.
- **Priority:** P0 (document root check).

## CFG-08 — Build and deploy hygiene

- **Severity:** MEDIUM — CONFIRMED
- **Explanation:** No CI configuration, no Dockerfile and no deploy script were found. The following are present in the deploy tree:
  - `public/hot` (Vite dev-server marker)
  - `staging_deploy/`, `scratch/`
  - two frontend build outputs (`frontend/dist`, `public/assets`)
  - `node_modules/` (54 MB) and `vendor/`
  - `.phpunit.result.cache`
  - `composer.json` `"optimize-autoloader": false`
- **Fix:** A reproducible build:
  ```
  composer install --no-dev -o
  npm ci && npm run build   # in frontend/, output to public/
  php artisan config:cache route:cache view:cache
  ```
  Deploy only the artifacts and delete `public/hot`.
- **Priority:** P2.

## CFG-09 — Frontend dependency manifest incomplete

- **Severity:** LOW — CONFIRMED
- **Explanation:** `frontend/node_modules` contains `@firebase/*` and `@grpc/*`, but `frontend/package.json` does not declare `firebase`. `frontend/src/services/firebase.js` states it loads Firebase "compat scripts dynamically" from a CDN. The extra packages are leftovers, and the CDN script is an unpinned third-party script.
- **Fix:** Either declare `firebase` and bundle it, or pin the CDN version with SRI. Then delete the orphan packages.

## CFG-10 — Logging and monitoring

- **Severity:** MEDIUM — CONFIRMED
- **Explanation:**
  - `LOG_CHANNEL=stack` / `LOG_STACK=single`: one unrotated file, `storage/logs/laravel.log`, already **73 MB**.
  - 6 lines contain a full Telegram bot-token URL.
  - No error tracking (Sentry etc.), no uptime or queue monitoring.
- **Fix:** `LOG_STACK=daily` with `LOG_DAILY_DAYS=14`, redaction of secrets in URLs, an error tracker, and alerts on callback failures and balance anomalies.
- **Priority:** P2.

## CFG-11 — Environment separation

- **Severity:** MEDIUM — CONFIRMED
- **Explanation:**
  - Production `.env` sits alongside local artifacts: `database/database.sqlite`, a Windows path in the logs (`C:\Users\ASUS\Documents\lak44-laravel`), and the dev-server `public/hot`.
  - `SoftApiService::getConfig()` (`:36-39`) silently rewrites localhost home URLs to the production domain.
  - `game_provider_mock_mode` is a runtime setting.
- **Fix:** Separate `.env` per environment, a staging environment with sandbox provider credentials, and no production secrets on developer machines.
