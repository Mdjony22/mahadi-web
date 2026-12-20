# 09 — Final Audit Report

**Project:** LAK44 (`D:\lak44-main-file`)
**Date:** 2026-12-03
**Audit type:** Comprehensive technical audit, audit-first, with no remediation performed.

## 1. Scope and method

| Phase | What was done |
|---|---|
| 1. Architecture | Mapped 298 routes, 5 auth guards, 4 portals (player SPA, admin, agent, referral) and the external integrations |
| 2. Stack | Laravel 12.64 / PHP ^8.2, MySQL/MariaDB, React 19 + Vite, SoftAPI, SMS gateways, Telegram, Firebase FCM; aaPanel-style hosting (`/www/wwwroot/...`) |
| 3. Static review | Controllers, services, middleware, models, Blade layouts, migrations, config |
| 4. Security/config | OWASP-style review of auth, RBAC, CSRF, XSS, uploads, IDOR, SQLi, secrets, headers, proxies |
| 5. Database | Migrations, indexes, FKs, locking, retention, backups |
| 6. Reliability/tests | Full PHPUnit run (in-memory SQLite, outbound HTTP blocked) plus 4 isolated PoC tests |
| 7. Classification | Every finding tagged VERIFIED (PoC) / CONFIRMED (code) / POTENTIAL / INFO |
| 8–9. Reporting | This document set |

**Constraints respected:** no production access; no DB connection; no source/config/data modification; no dependency installs; no registry or network scans; secrets were never printed.

## 2. Consolidated findings (critical and high)

| ID | Title | Sev. | Evidence | Location |
|---|---|---|---|---|
| SEC-01 | Unsigned game callback credits or debits any balance | CRITICAL | **VERIFIED**: ৳100→৳5,100 (win), ৳100→৳877 (fake refund) | `app/Services/SoftApiService.php:992-1018`; `routes/web.php:384-386` |
| SEC-02 | `APP_DEBUG=true` with `APP_ENV=production` | CRITICAL | CONFIRMED in `.env` | `.env` |
| SEC-03 | Provider token/secret hard-coded (also the AES-ECB key) | HIGH | CONFIRMED | `SoftApiService.php:26-27, 43-44` |
| SEC-04 | Player username → stored XSS in the admin panel | HIGH | **VERIFIED** | `layouts/admin.blade.php:424-442`; `PlayerApiController.php:959`; `AdminUserController.php:336` |
| SEC-05 | Uploads keep the client extension in the web root (HTML/SVG XSS, possible RCE) | HIGH | **VERIFIED** (.html stored) | `PlayerApiController.php:602` + 25 similar sites |
| SEC-06 | `manage_staff` → impersonate or create super-admin | HIGH | CONFIRMED | `AdminStaffController.php:68-87, 221-242`; `Admin.php:48-56` |
| SEC-07 | Agent can debit any player without consent | HIGH | CONFIRMED (PoC blocked by test FK) | `AgentController.php:714-717, 914-940` |
| SEC-08 | Callback `member_account` collision → cross-account settlement | HIGH | CONFIRMED | `SoftApiService.php:1163-1174` |
| SEC-09 | No admin/agent login throttling; seeded default credentials | HIGH | CONFIRMED / prod POTENTIAL | `routes/web.php:395, 402`; migration `2026_08_07_000001:179-232` |
| SEC-10 | DB dumps, service-account key, session cookies, bot token in logs inside the project | HIGH | CONFIRMED | `database/backups/`, `storage/app/`, `cookies.txt`, `storage/logs/laravel.log` |
| DB-01 | `bet_records` deleted after 24 h, `admin_audit_logs` after 3 days | HIGH | CONFIRMED | `CleanupOldLogsCommand.php:36-57`; `routes/console.php` |
| DB-05 | Migration seeds funded default accounts | HIGH | CONFIRMED / prod POTENTIAL | migration `2026_08_07_000001:179-232` |
| CQ-01 | Three parallel balance stores (`players`/`users`/`wallets`) with id confusion | HIGH | CONFIRMED | `SoftApiService.php:1229-1546`; `Player.php:386-389` |

Medium, low and informational items are in 02 (SEC-11…19), 03 (CQ-02…11), 04 (DB-02…08), 05 (PERF-01…07), 06 (CFG-01…11) and 07 (REL-01…06).

**Verified vs. potential:** 5 items were reproduced by executed tests (SEC-01, SEC-04, SEC-05, SEC-12, SEC-13). The other items are code-confirmed or depend on server facts, and are labelled as such in each document.

## 3. Overall assessments

**Security: CRITICAL RISK.** The core money path (game settlement) has no authentication. Admin sessions can be hijacked through player-controlled input, and low-privilege staff can escalate to super-admin. The foundations are sound: Eloquent parameterized queries (no SQLi found), hashed OTP with attempt limits, encrypted 2FA secrets, HttpOnly/secure session cookies. But the critical gaps outweigh them.

**Code quality: POOR–FAIR.** Features work, and most money mutations use transactions with row locks. Maintainability is weak:
- god classes of up to 2,200 lines, and a 720-line callback function
- duplicated register/login/deposit paths
- dead code and stale copies (`staging_deploy/`, `scratch/`, 70 stale bundles)
- runtime schema checks
- swallowed exceptions

**Database health: FAIR, with dangerous policies.** Money uses decimal columns, and indexes were recently added. However:
- idempotency and audit data is deleted on a schedule
- uniqueness of TrxIDs and serial numbers is not enforced
- some admin balance edits skip row locks
- FKs were dropped
- secrets sit in plain-text settings
- there is no automated backup strategy

**Performance: FAIR (not measured).** No load data was available. The main risks are the DB-backed cache/session/queue, synchronous 6–15 s third-party calls inside requests, and a heavy per-callback query sequence holding a row lock. Admin panels use the runtime Tailwind CDN.

**Production readiness: NOT READY.** After Phase 0 (configuration and containment) and Phase 1 (eight targeted code fixes) in `08_RECOMMENDATIONS.md`, the platform would reach an acceptable baseline. The test suite (105/327 failing) must be repaired before CI can be relied on.

## 4. Remediation roadmap (summary)

| Phase | When | Goal |
|---|---|---|
| 0 | 24 h | Debug off; callback IP allow-list; abuse review and withdrawal freeze; secret rotation; default-account check; stop audit-data deletion; document-root and upload-execution check; remove dumps |
| 1 | Week 1 | Callback signature enforcement; flash-XSS fix and username rules; safe uploads; staff impersonation and role limits; agent debit control; login throttle and staff 2FA; row locks; unique indexes |
| 2 | Weeks 2–4 | CSRF on `/api/*`; generic errors; real CAPTCHA and OTP-gated bonuses; proxy trust; CSP/HSTS/SRI; Redis; queued notifications; log rotation and monitoring; backups; dependency audits |
| 3 | 1–3 months | Single ledger and balance source; refactor god classes; remove dead code; integer money; repaired test suite plus CI |

## 5. Areas requiring additional manual verification

1. **Live `.env` on the server:** `APP_DEBUG`, `APP_KEY` rotation status, `SESSION_*`, `LOG_*`.
2. **Exploitation history of SEC-01:** callback logs by source IP, provider GGR versus platform settlement, anomalous `bet_win_balance`, recent withdrawals.
3. **Default accounts** `admin` / `agent1` / `player1` / `clear1`: existence, password changed, balances.
4. **Web server:** the document root is `public/`; PHP is not executed under `public/uploads` / `public/storage`; which deploy path (`lak44-main-file` vs `lak44.com`) is live.
5. **Network topology:** is PHP reachable only through a trusted proxy or CDN (SEC-15)?
6. **Business rules:**
   - Is direct agent cashout (`type=withdraw`) intended (SEC-07)?
   - Are the registration bonus defaults intended?
   - Was the bet-record retention period chosen on purpose?
7. **Live DB schema versus migrations;** duplicate TrxIDs and serials; balance drift between `players`, `users` and `wallets`.
8. **Dependency CVEs:** run `composer audit` and `npm audit` (root and `frontend/`). These were not run because they need network access.
9. **Failing money-related tests** (agent request totals, VIP cashback, free-spin bonus): decide whether they reflect a changed specification or a real regression.
10. **The provider's official callback authentication scheme** (signature header, IP list), to implement SEC-01 correctly.

---

*This audit identifies risks; it is not a certification of security. The production environment was not tested, by design. Fixes will be implemented only after explicit authorization from the client.*
