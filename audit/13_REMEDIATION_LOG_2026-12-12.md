# Remediation Log: 2026-12-12 (follow-up to audit 12)

The Owner approved "fix all". Code changes were made locally only. **Nothing has been deployed, no production data was touched, and no migration has been run on production.**
A pre-change backup of `app/ routes/ bootstrap/ config/ database/ tests/` was taken (session scratchpad).

## Fixed in code
| Audit ID | Fix | Files |
|---|---|---|
| C-2 | Game refund is only paid back against a bet that was actually debited, capped at the debited amount. An unknown or non-debited refund is recorded as `refund_review` (not credited). A rollback of a won bet also reverses the paid win (it is flagged for review if the balance is insufficient). | `app/Services/SoftApiService.php` |
| C-3 | New `provider_transactions` ledger with unique `(player_id, action-group:serial)`, written in the same DB transaction as the balance change. A retried provider event can no longer be applied twice. Every game balance change now has `balance_before` / `balance_after`. | `SoftApiService.php`, `app/Models/ProviderTransaction.php`, migration `2026_12_12_000001` |
| C-3b | A win arriving after a zero `settle` attaches to the same bet instead of creating a second record | `SoftApiService.php` |
| C-4 (game part) | `provider_transactions` is the auditable ledger for game money | as above |
| C-1 | Webhook signature: tolerant V2 (`t.delivery.body` or `t.body`, both HMAC + 300 s). V1 only for `*.test_ping`. Rejections now log diagnostics (header presence, clock skew, secret count; no secrets or body). | `AutoPaymentController.php`, `MhPayClient.php` |
| C-1 | Reconcile window 3 → 30 days (`--days`), with back-off: 1 min / 15 min / 60 min by age | `ReconcileGatewayPaymentsCommand.php` |
| C-1b | A webhook body never changes deposit state by itself (pending, manual-pending and cancel all go through the verify API). Verify-mismatch is flagged under the row lock. `SESSION_NOT_FOUND` more than 24 h after expiry → expired. | `AutoPaymentService.php` |
| C-5 | `addNonWithdrawableFunds` no longer double-counts the credit in `required_turnover` | `app/Models/Player.php` |
| C-6.1 | Daily reward is row-locked and re-checked inside the transaction; route throttled | `ProfileController.php`, `routes/web.php` |
| D-High | Role escalation: reserved slugs, protected roles are editable by super admin only, no editing your own role, no granting permissions you don't hold; audit log attributed to the admin guard | `AdminRoleController.php` |
| D-Med | Real client IP behind Cloudflare (trusted proxies = loopback/private + Cloudflare ranges; `CF-Connecting-IP` fallback only when the peer is Cloudflare). This also removes XFF spoofing on direct origin hits. | `bootstrap/app.php`, `app/Support/TrustedProxies.php`, `app/Http/Middleware/ResolveCloudflareClientIp.php` |
| D-Med | Throttles: `/register`, `/profile/register`, reward, voucher, PIN, referral `link-player` / `search-user` / `transfer` | `routes/web.php` |
| D-Med | Sessions and remember-me revoked after password change or reset | `Player::invalidateOtherSessions`, `ProfileController`, `PlayerSecurityController` |
| D-Med | Firebase service-account upload requires `manage_settings`; top-balance API requires `manage_users` | `routes/web.php` |
| D-Low | PIN change requires the current password | `ProfileController.php` |
| Perf | `Schema::hasTable('wallets')` memoized; per-callback log line moved to DEBUG (`provider_transactions` keeps the record) | `SoftApiService.php` |
| DB | Additive indexes: reconcile sweeper index; `voucher_claims(voucher_id, player_id)` unique and a re-attempt of the `deposit_requests.transaction_id` unique, each only if there are no duplicates | migration `2026_12_12_000002` |
| DevOps | `deploy.sh`: composer, `migrate --force`, caches, queue restart, cron reminder (no `artisan down`, so callbacks stay live) | `deploy.sh` |

## Tests
- Baseline before changes: 409 tests, 97 failing (pre-existing, unrelated).
- After: 420 tests, the **same 97 pre-existing failures, 0 new failures**.
- New regression tests:
  - `GameCallbackIntegrityTest` (7)
  - `SecurityAuditFixes20261212Test` (5)
  - 4 new gateway tests in `AutoPaymentGatewayTest`
- Tests updated to the new intended behaviour:
  - `SoftApiGameTest::test_callback_refund_rollback_action`: an unknown refund is no longer credited;
  - two manual-pending tests: state now comes from the verify API.

## Not changed (needs Owner decision, data, or a separate task)
- **Webhook root cause:** the new diagnostics log line will show which variant fails. Also check the secret and server time.
- `Admin::isSuperAdmin()` `username === 'admin'` shortcut kept. Removing it could lock out the owner account if that account has no `super-admin` role. Assign the role first, then remove the shortcut.
- Admin 2FA, stricter CSP, POST-only logout, settings allowlist: UI-affecting, so planned as a separate task.
- Captcha is a plain-text code (not used by the SPA); a real captcha needs a new dependency.
- Gross-win withdrawability rule: a business decision.
- Game-callback auth (token in the URL, ECB payload) is defined by the provider protocol and cannot be changed unilaterally.
- Unified ledger for non-game money and nightly reconciliation: next phase.
- Historical balance corrections: Level-2, after review of `provider_transactions` / `refund_review` data.
- The 73 MB `laravel.log` was not deleted (it is evidence). Rotate or archive it on the server.
- Agent commission "double write": verified not a double credit (`agent_profiles.commission_balance` is a mirror, zeroed on conversion).

## Independent review (mj-reviewer): findings and resolution
| # | Severity | Finding | Resolution |
|---|---|---|---|
| 1 | High | A combined bet+win in a reused round attached to the old loss bet, so the new stake was never debited | Re-open now applies to pure wins only (`$betAmount <= 0`). Covered by a regression test. |
| 2 | Medium | VIP cashback turnover multiplier lost after the turnover fix | `VipCashbackService` adds the extra (multiplier − 1) wagering explicitly |
| 3 | Medium | A refund flagged for review was keyed, so a later valid retry was skipped forever | Review ledger rows are no longer keyed; retries are re-evaluated |
| 4 | Medium | SESSION_NOT_FOUND could expire `manual_pending` deposits | Now applies to `pending` only |
| 5 | Medium | Code live before its migration would 500 every callback | Ledger guarded by a memoized `hasTable('provider_transactions')`. Deploy notes updated (FPM/OPcache reload, release-dir advice). |
| 6 | Low | Session wipe is database-driver only and has no guard column | Documented. Remember-token rotation covers every driver. |
| 7 | Low | `TRUSTED_PROXIES_EXTRA` is read before `.env` loads | Documented: it must be a real server environment variable |
| 8 | Low | Anyone routing through Cloudflare can still forge XFF | Server action: firewall the origin to Cloudflare IPs and enable Authenticated Origin Pulls |
| 9 | Low | Any unique violation was answered as a duplicate (200) | Only the `provider_transactions` key counts as a duplicate; anything else is logged and returns 500 |

Final full suite: 425 tests, the same 97 pre-existing failures, **0 new failures**. The reused-round regression test was added afterwards and passes in a targeted run.
