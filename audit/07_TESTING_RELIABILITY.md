# 07 — Testing & Reliability Audit

## How the tests were run (safe, non-destructive)

```
HTTP_PROXY=http://127.0.0.1:9 HTTPS_PROXY=http://127.0.0.1:9 \
php vendor/bin/phpunit --do-not-cache-result --log-junit <scratchpad>/junit.xml
```

- `phpunit.xml` forces `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`. No MySQL and no production database is touched.
- The proxy variables point at a closed local port, so any outbound Guzzle call (game provider, SMS, Telegram, FCM) fails locally instead of reaching a real service. `app/` contains no raw `curl`/`fsockopen` calls that could bypass this.
- **Side effect, disclosed:** Laravel's log channel is not overridden in `phpunit.xml`, so the test runs appended about 40 lines tagged `testing.*` to `storage/logs/laravel.log` (timestamps 2026-12-03 18:5x–19:0x). No other project file was changed.

## Result of the existing suite

| Metric | Value |
|---|---|
| Test files | 49 Feature + 1 Unit (`ExampleTest` only) |
| Tests | **327** |
| Passed | **222** |
| Failures | **54** |
| Errors | **51** |
| Duration | 47 s |

### Failure root causes (grouped)

| Cause | Approx. count | Meaning |
|---|---|---|
| Fixtures out of date (`players.phone NOT NULL`, `UNIQUE players.username`, `no such table: wallets/users`) | ~40 | Tests were not updated after the Oct-2026 schema restructuring |
| Tests reference deleted classes (`App\Models\Affiliate`, `App\Models\Clear`, `layouts/affiliate.blade.php`) | 7 | Dead tests |
| Admin pages return 302 / missing `success` session | ~30 | Test admins lack the RBAC permissions now enforced, or the redirect behaviour changed |
| SPA served instead of Blade (`<!doctype html>` assertions) | ~12 | Routes now return the React shell |
| GD extension missing locally | 2 | Environment; not an app bug |
| **Assertions on money totals fail** (e.g. `AgentWithdrawalModuleTest` expected 500 got 1000; `VipCashbackSystemTest` expected 5 got 105; `DailyFreeSpinBonusTest` expected 50 got 150; `SmsOtp…` expected 0 got 2500) | ~8 | Either behaviour changed or there are real balance-logic regressions. **Needs triage** |
| **`SecurityHardeningAuditTest::test_fake_postman_unencrypted_callback_is_rejected`** | 1 | **Real security regression**: confirms SEC-01 |

Conclusion: the suite is **not a usable safety net** in its current state. About a third of it fails, so regressions (like SEC-01) go unnoticed.

## Coverage gaps (critical workflows without a working test)

1. Callback authentication: the only test fails, and other callback tests error on fixtures.
2. Callback idempotency under concurrency and after the 24 h `bet_records` cleanup.
3. Concurrent withdraw submit and admin refund (lost update, DB-03).
4. Upload extension handling (SEC-05).
5. XSS in flash messages and usernames (SEC-04).
6. Staff impersonation privilege boundaries (SEC-06).
7. Agent `type=withdraw` authorization (SEC-07).
8. Login throttling for admin and agent.
9. No unit tests for the money maths (`Player::getWithdrawableBalance`, turnover, bonus).
10. No frontend tests (React).

## Reliability risks

| ID | Risk | Evidence | Severity |
|---|---|---|---|
| REL-01 | Bet history deleted hourly breaks refund idempotency | DB-01 | HIGH |
| REL-02 | Errors after commit tell the player "failed" for a completed withdrawal | CQ-07 | MEDIUM |
| REL-03 | Synchronous Telegram/FCM/SMS in requests, up to 6–15 s each | PERF-01 | MEDIUM |
| REL-04 | Single unrotated 73 MB log, no alerting | CFG-10 | MEDIUM |
| REL-05 | No queue worker or scheduler evidence in the repository; commission conversion and cleanup depend on cron | `routes/console.php` | MEDIUM (verify) |
| REL-06 | 514 historical `production.ERROR` entries (missing classes, undefined routes, redeclared methods) show changes deployed without tests | `storage/logs/laravel.log` | INFO |

## PoC tests written for this audit (kept outside the project)

`C:\Users\JONI\AppData\Local\Temp\claude\s\133314173122\scratchpad\poc\`

| File | Proves | Result |
|---|---|---|
| `AuditCallbackPocTest.php` | Unsigned win and refund callbacks credit balance; captcha leaks its answer | 100→5100, 100→877, captcha in JSON |
| `AuditXssPocTest.php` | Player username executes as script in the admin page | Payload present raw in admin HTML |
| `AuditUploadPocTest.php` | Deposit screenshot stored as `.html` in the web root | `uploads/deposits/…html` (written to scratch `public_path`) |
| `AuditAgentPocTest.php` | Agent debit of an arbitrary player | Inconclusive (FK error in the SQLite test schema); leaked a raw SQLSTATE |

These can be moved into `tests/Feature/Security/` as regression tests when fixes are authorized. They should fail before the fix and pass after it.
