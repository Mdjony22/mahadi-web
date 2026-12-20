# 01 — Executive Summary

**System:** LAK44 online gaming platform. Laravel 12 backend; React SPA for players; Blade panels for admin, agent and referral; SoftAPI game aggregator; SMS, Telegram and Firebase integrations.
**Audit type:** Audit-first. Static review, the existing test suite, and isolated PoC tests (in-memory SQLite, outbound network blocked).
**Date:** 2026-12-03
**Changes made to the project:** None to source, config or data. The only new files are the reports in `/audit`. Test runs appended about 40 `testing.*` lines to `storage/logs/laravel.log`.

## Bottom line

The platform is **not safe to keep running as-is**:

1. **Anyone on the internet can add money to any player account.** The game-provider callback (`/api/game/callback`, `/notify`) does not check its signature. In an isolated test, one unauthenticated request raised a test player's balance from ৳100 to ৳5,100, and the credited amount was marked as withdrawable.
2. **The production `.env` has `APP_DEBUG=true`.**

Both must be contained immediately. Separately, existing balances and pending withdrawals should be checked for prior abuse.

## Findings count

| Severity | Count | Examples |
|---|---|---|
| CRITICAL | 2 | Unsigned callback balance manipulation (VERIFIED); debug mode on in production `.env` |
| HIGH | 11 | Admin-panel XSS via username (VERIFIED); HTML upload into web root (VERIFIED); staff → super-admin escalation; agent can debit any player; callback account confusion; no admin login throttling plus seeded default credentials; hard-coded provider secret; secrets and DB dumps in the project tree; bet history and admin audit log auto-deleted; parallel balance stores |
| MEDIUM | ~20 | CSRF disabled on `/api/*`; captcha leaks its answer (VERIFIED); raw SQL errors shown to users (VERIFIED); lost-update races; no unique TrxID index; weak CSP / unpinned CDN; trust-all-proxies; synchronous notifications; log hygiene |
| LOW / INFO | ~10 | Session length, 2FA challenge retry, float money maths, stale assets |

## Assessment snapshot

| Area | Rating | One-line reason |
|---|---|---|
| Security | **Critical risk** | Unauthenticated balance credit, XSS against admins, privilege escalation |
| Code quality | **Poor–Fair** | Working features, but very large duplicated classes and three balance stores |
| Database health | **Fair, with high-risk policies** | Decimal money and good locking in many places; idempotency data deleted hourly; missing unique keys |
| Performance | **Fair (unmeasured)** | Database-backed cache/session/queue, synchronous third-party calls, heavy callback path |
| Testing | **Poor** | 327 tests, 105 failing; the failing security test went unnoticed |
| Production readiness | **Not ready** until Phase 0 and Phase 1 of `08_RECOMMENDATIONS.md` are done |

## Immediate actions (owner: client and ops, today)

1. Set `APP_DEBUG=false`.
2. IP-restrict the callback endpoints to the provider.
3. Review recent callbacks and pending withdrawals for abuse.
4. Rotate the provider, Telegram, Firebase and DB secrets.
5. Verify the default `admin` / `agent1` / `player1` accounts are gone.
6. Stop the hourly deletion of `bet_records` and `admin_audit_logs`.
7. Confirm the document root is `public/`.

The full details, evidence and fixes are in documents 02–09. **No fixes will be applied without explicit authorization.**
