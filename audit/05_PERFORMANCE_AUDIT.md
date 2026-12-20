# 05 — Performance Audit

Method: static review plus repository artifact sizes. **No load testing and no production metrics were available.** Response times were therefore not measured; every item below is a code- or config-level risk.

## PERF-01 — Synchronous third-party HTTP calls inside user requests

- **Severity:** MEDIUM — CONFIRMED (code)
- **Files:**
  - `PlayerApiController.php:645-646` (deposit) and `:832-833` (withdraw) call `TelegramService::send…` and `FirebaseService::send…PushToAdmins` inline
  - timeouts: Telegram 6 s (`TelegramService.php:182`), FCM 6 s (`FirebaseService.php:185, 340`), SMS 10–15 s (`SmsService.php:495, 614, 752, 887`)
  - no queued jobs exist (`ShouldQueue` / `dispatch(` appear nowhere in `app/`)
- **Impact:** A slow Telegram or FCM endpoint adds up to 6–12 s to deposit and withdraw requests. PHP-FPM workers are tied up, which causes cascading slowness under load.
- **Fix:** Move notifications to queued jobs (`QUEUE_CONNECTION=database` is already configured) and run a supervisor-managed `queue:work`.
- **Priority:** P2.

## PERF-02 — Game callback is DB-heavy

- **Severity:** MEDIUM — CONFIRMED (code)
- **File:** `SoftApiService.php:971-1693`
- **Per callback, roughly:**
  - `Setting` reads
  - 2–4 `Schema::hasTable('wallets')` information_schema queries
  - `User` lookup with an OR across username and phone
  - `Player` lookup
  - lock on `players` and `wallets`
  - up to 4 `BetRecord` lookups with OR across 3 columns (`serial_number OR bet_id OR bet_id LIKE 'BET-…'`), which cannot use a single index efficiently
  - a `Game` lookup with OR
  - writes to 3 balance tables
  - `BetRecord` / `LiveBet` writes
  - commission processing
  - 2 `Cache::put`, which are DB writes with the database cache store
- **Impact:** Callbacks are the highest-volume endpoint on a casino site. Each one holds a `players` row lock for the whole sequence, so concurrent bets by the same player serialize, and provider timeouts or retries become more likely.
- **Fix:**
  1. Remove the `Schema` checks.
  2. Store one canonical `serial_number` with a unique index and look it up by equality only.
  3. Write balance only to `players`.
  4. Move cache to Redis.
  5. Move commission processing to a queue.
- **Priority:** P2.

## PERF-03 — Database used for cache, session and queue

- **Severity:** MEDIUM — CONFIRMED (`.env`)
- **Explanation:** `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`. The public catalog bootstrap is cached for 180 s in the DB cache (`PlayerApiController.php:89`), and every page view writes the session row.
- **Fix:** Redis.
- **Priority:** P2.

## PERF-04 — Frontend and static assets

- **Severity:** LOW — CONFIRMED
- **Evidence:**
  - `public/assets` holds 70 stale bundles (34 MB). Only one is used, so this is disk and deploy bloat rather than page weight.
  - The admin and player Blade layouts load **Tailwind Play CDN** (`cdn.tailwindcss.com`), which compiles CSS in the browser at runtime and is documented as not for production. They also load unversioned Alpine/Chart.js from jsDelivr.
  - `resources/views/layouts/app.blade.php` is about 3,400+ lines, with inline CSS/JS on every render.
  - APKs (33 MB) are served from `public/apk`; acceptable, but should have long-cache headers.
- **Fix:** Compile Tailwind at build time for the Blade panels, pin and self-host scripts, and remove stale bundles.
- **Priority:** P3.

## PERF-05 — SPA bootstrap does per-request work

- **Severity:** LOW — CONFIRMED
- **File:** `routes/web.php:125-194`
- **Explanation:** Every SPA page reads `public/index.html` from disk, runs a Player query with `OR username`, a favorites query, and string replacement. The catalog part is cached.
- **Fix:** Acceptable for now. Could cache the HTML template in memory (OPcache preloading or a config value).
- **Priority:** P3.

## PERF-06 — Potential N+1 and unbounded queries (sample)

- **Severity:** LOW — POTENTIAL
- **Observations:**
  - `PlayerApiController::getUnifiedTransactions` (`:1241-1533`) merges several sources in PHP.
  - Admin dashboards aggregate across large tables (`AdminController::dashboard`).
  - `bet_records` is kept small only *because* it is deleted every 24 h (DB-01). Once deletion is stopped, as recommended, these queries need pagination and indexes on `(player_id, created_at)` and `(status, created_at)`.
- **Fix:** Profile with Laravel Telescope/Debugbar on staging, add `->with()` where loops touch relations, and paginate everything.
- **Priority:** P3.

## PERF-07 — Scalability notes

- No horizontal-scaling blockers apart from the file-based uploads in `public/uploads`, which need shared storage or object storage if more than one web node is used.
- Scheduled tasks (`agent:convert-commissions` daily, `logs:cleanup` hourly) need `schedule:run` cron. Confirm it is configured on the server.
