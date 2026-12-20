# 11 — MHPay Automatic Deposit & Withdrawal: Implementation Report (2026-12-04)

Implemented in this project copy only. **Nothing has been deployed and no real MHPay call was made** (no sandbox credentials were provided). All gateway behaviour was tested against faked HTTP responses built from the documentation in `prompt.txt`.

## 1. How it works

| | Manual system ON (default) | Manual system OFF |
|---|---|---|
| Deposit page | Existing manual wizard, unchanged | Automatic panel: amount → MHPay hosted checkout → return → server verifies |
| Withdraw page, "Gateway" tab | Existing manual form, unchanged | Automatic panel: methods, limits and required fields come live from `/payment/withdraw/methods` |
| Agent withdraw tab | Unchanged | Unchanged (agent cash-out is not part of the manual/automatic switch) |
| Manual submit endpoints | Unchanged | Rejected server-side (403), so hiding the UI is not the only control |
| Automatic endpoints | 403 | Active |
| Admin manual deposit/withdraw pages | Unchanged | Unchanged. Pending manual requests can still be processed |

Switching modes changes no balance, transaction or history. In-flight gateway transactions keep being reconciled after a switch back to manual.

## 2. Files

**New**
- `database/migrations/2026_12_04_000001_create_gateway_transactions_table.php`: an additive table; no existing table is altered.
- `app/Models/GatewayTransaction.php`
- `app/Services/MhPay/MhPayConfig.php`: settings, with the API key and webhook secret **encrypted at rest** (APP_KEY).
- `app/Services/MhPay/MhPayClient.php`: the 5 documented endpoints only, with documented headers, timeouts (5 s connect / 20 s) and retries for GETs only.
- `app/Services/MhPay/AutoPaymentService.php`: ledger logic (crediting, deduction, refund, idempotency).
- `app/Http/Controllers/AutoPaymentController.php`: player endpoints and the webhook.
- `app/Http/Controllers/AdminPaymentGatewayController.php` + `resources/views/admin/payment_gateway/index.blade.php`: admin page.
- `app/Console/Commands/ReconcileGatewayPaymentsCommand.php` (`mhpay:reconcile`, scheduled every minute).
- `frontend/src/components/AutoDepositPanel.jsx`, `frontend/src/components/AutoWithdrawPanel.jsx`
- `tests/Feature/AutoPaymentGatewayTest.php` (17 tests)

**Changed (minimal, guarded)**
- `PlayerApiController.php:523,583,685,761`
  - Automatic-mode flags and guards.
  - Deposit methods hidden in automatic mode.
  - The hidden gateway deposit method can never be used manually.
- `DepositController.php:63`, `WithdrawController.php:65`: the same guard on the Blade fallback forms.
- `AdminController.php:1018`: manual Approve/Reject is refused for gateway-linked withdrawals. Without this, a refund while the gateway pays out would mean a double payout.
- `routes/web.php`: 3 player routes, the webhook route, 5 admin routes (`manage_settings` permission).
- `routes/console.php`: schedule. `ValidateCsrfToken.php`: webhook path only.
- `layouts/admin.blade.php`: "Payment Gateway" sidebar link.
- `frontend/src/services/api.js`, `DepositPage.jsx`, `WithdrawPage.jsx`: render the panels only when `payment_mode === 'automatic'`.
- The SPA was rebuilt; `public/index.html` now points to `assets/index-B26kn0lg.js`. CSS is unchanged.

## 3. Financial safety

- **Deposits are credited only after `GET /payment/verify/{trackingUuid}`** (`AutoPaymentService.php:123`). All of the following must hold:
  - `status = SUCCESS` and `isVerified = true`;
  - `trackingUuid` and `externalOrderId` match our session;
  - `amount` equals our amount and `paidAmount ≥ amount`;
  - the currency matches.
  - Any mismatch goes to **needs_review** with no credit.
- The webhook (`AutoPaymentController.php:157`):
  - The `X-MHPAY-Signature` HMAC-SHA256 is checked with `hash_equals`.
  - The body is used only to find the session; the outcome is re-fetched from the verify API. A forged or replayed webhook cannot credit anything (tested).
- Browser return (`?mhpay_ref=`) also only triggers server-side verification, and only for the player's own session (ownership checked).
- **Exactly-once credit:**
  - The gateway row is locked (`lockForUpdate`) and its status re-checked.
  - The player row is locked.
  - The mirrored `deposit_requests.transaction_id = MHPAY-{trackingUuid}` is unique at DB level.
- Bonus and turnover use the same formula as a manually approved deposit.
- **Withdrawals** (`AutoPaymentService.php:372`):
  - The same pre-conditions as manual: phone verified, only the bet-win balance is withdrawable, deduction under row lock.
  - Then `POST /payment/withdraw/create` with `referenceId` = `idempotencyKey` = our unique reference.
  - Only the documented `requiredFields` are forwarded.
- Outcome handling (`AutoPaymentService.php:467`):
  - **201** → pending; the status is polled.
  - **Documented 4xx** (400 / 401 / 403 / 429) → payout not created → automatic **refund** (same refund rules as a manual reject).
  - **409** DUPLICATE_REFERENCE / IDEMPOTENCY_CONFLICT → **needs_review**, with no automatic refund.
  - **Timeout / 5xx** → outcome unknown → **money stays deducted**, re-submitted with the **same idempotencyKey**. After 5 attempts → needs_review.
- needs_review payouts can be resolved only by a **super admin** ("Mark Paid" / "Refund", note required), after checking the MHPay dashboard. Every admin action is written to `admin_audit_logs` and `activity_logs`.
- The API key and secret are never returned to the browser. Admin fields are write-only with a masked hint (tested).

## 4. Verification

- `tests/Feature/AutoPaymentGatewayTest.php`: **17/17 pass**. It covers:
  - the mode switch;
  - manual endpoints blocked in automatic mode;
  - the documented create payload and headers;
  - crediting once across player verify + reconcile;
  - no credit on PENDING or SUCCESS-unverified;
  - no credit on an amount mismatch;
  - ownership;
  - cancelled sessions;
  - bad webhook signature → 401, and a signed webhook crediting the *verified* amount (not the body amount);
  - the payout payload, including dropping an undocumented field;
  - refund on a 400;
  - unknown outcome → retry with the same idempotency key;
  - polling FAILED → exactly one refund;
  - the withdrawable limit;
  - admin manual reject blocked;
  - secrets not rendered and encrypted at rest.
- Full suite: **367 tests, 0 new failures**. The 53 failures and 51 errors are the same pre-existing set by name (outdated fixtures, see 07).
- `npx oxlint`: no new errors. `vite build`: OK.
- **Not verified:**
  - real MHPay sandbox or production calls;
  - the UI in a real browser;
  - the migration on MySQL (it ran on SQLite);
  - cron on the server.

## 5. Gaps in the documentation, and what was done about them

| Gap | Handling |
|---|---|
| HTTP method of `/payment/verify/:trackingUuid` not stated | Implemented as GET. **Confirm in the sandbox.** |
| The key used to sign webhooks is not named | The admin "Webhook Signing Secret" field. If empty, the Branch API key is used. If signatures fail, crediting still happens through return-page verification and the 1-minute reconcile job. |
| Payout statuses other than `PENDING` not documented | SUCCESS / COMPLETED → completed. FAILED / REJECTED / CANCEL(LED) / EXPIRE(D) → refunded. Anything else stays pending and is logged; after 7 days → needs_review. **Confirm the real status values with MHPay.** |
| No payout webhook documented | Status is polled every minute. A webhook containing `requestRef` also triggers a poll. |
| Error body field for codes (`INVALID_API_KEY` …) | Read from `errorCode` / `error_code` / `code`. Behaviour depends on the HTTP status, so the exact field name is not critical. |
| `totalDeduction` (gateway fee) | Recorded only. The player is charged the requested amount; the fee comes from the merchant balance, as the doc's example shows. |

## 6. Steps to go live

1. Deploy the code and run `php artisan migrate`.
2. Make sure the scheduler runs: `* * * * * php artisan schedule:run` (needed for `mhpay:reconcile`).
3. `APP_URL` must be the public HTTPS domain: it builds the `redirectUrl` and `callbackUrl`.
4. Admin → **Payment Gateway**:
   - enter the Branch API key and the whitelisted domain (and the webhook secret if MHPay provides one);
   - click **Test Connection**;
   - the automatic endpoints only work with Manual OFF, so switch to OFF briefly during low traffic, make one small real deposit and one small payout with a test account, and confirm both on the MHPay dashboard. Switch back to ON if anything looks wrong.
5. Turn **Manual System OFF** to go automatic. Watch the needs_review count on the admin page and `storage/logs` for `MHPay` lines.
6. Do not toggle the hidden deposit method "MHPay Gateway (Automatic)" to active on the Deposits page.

## 7. Update 2026-12-04: aligned with the full MHPAY API documentation (`prompt.txt`)

The updated documentation resolves the gaps in section 5. Changes:

| Area | Before | Now |
|---|---|---|
| Deposit verify | Required `isVerified = true` and `transaction.paidAmount` (neither field exists in the API, so **no real deposit would ever have been credited**) | `data.status = SUCCESS` is authoritative (plus `isCompleted` must not be `false`); amount (numeric string accepted, e.g. `"500.00"`), currency, `trackingUuid` and `externalOrderId` must match |
| Transaction fields | `gateway`, `transactionId` | `gatewayCode`, `trxId`, `customerTrxId` |
| Auth / domain headers | `mhpay-api-key` + Bearer for payments, `X-API-Key` for payouts, `Origin`/`Referer` | `Authorization: Bearer` + `X-Domain` on every call (documented server-to-server form) |
| Create payment | sent `currency`; no `cancelUrl` | `currency` dropped (BDT only); `cancelUrl` = return page, so cancelled customers come back and the session is closed via verify |
| Webhook signature | V1 only; fell back to the API key as the secret | V2 (`t` + delivery id, 300 s tolerance) preferred, V1 for test pings; account and Branch secrets; **unsigned webhooks always rejected** |
| Webhook events | any payload with `trackingUuid` / `requestRef` | `payment.*` by `trackingUuid`; `withdraw.*` by `requestRef` (or our `referenceId`); `*.test_ping` acknowledged without processing |
| Payout statuses | guessed (`SUCCESS`, `FAILED`, …) | documented: `COMPLETED` → paid; `REJECTED` → refund; `PENDING_REVIEW` / `PENDING` / `CLAIMED` → wait |
| Payout 409s | all → needs_review | `DUPLICATE_REFERENCE` / `IDEMPOTENCY_CONFLICT` → needs_review; `CONCURRENT_BALANCE_CONFLICT` / `DUPLICATE_WITHDRAW_REQUEST` / `REPLAY_DETECTED` → re-submit with the same idempotencyKey (max 5) |
| Payout request signing | not supported | optional admin toggle; HMAC of `timestamp.requestId.rawBody`, Branch secret else account secret, new request id per send |
| Payout callbackUrl | not sent | sent only when `APP_URL` is on the Branch domain (otherwise MHPAY returns 403) |
| Session expiry | 5–1440 | 1–1440 |
| Admin "Test Connection" | `/payment/withdraw/methods` | `/payment/branch-info` (shows Branch name and allowed domain, and the rejected domain on `UNAUTHORIZED_DOMAIN`) |

Files: `app/Services/MhPay/{MhPayClient,MhPayConfig,AutoPaymentService}.php`, `app/Http/Controllers/{AutoPaymentController,AdminPaymentGatewayController}.php`, `resources/views/admin/payment_gateway/index.blade.php`, `tests/Feature/AutoPaymentGatewayTest.php`. No migration and no frontend change.

Verification: `AutoPaymentGatewayTest` 29/29 pass (12 new). Full suite 379 tests; the 53 failures and 51 errors are the same pre-existing count, none in gateway code. Still not verified: real MHPAY calls.

Go-live additions: save the account **Webhook Signing Secret** (`whsec_...`); without it every webhook is rejected and crediting relies on the return page and the 1-minute reconcile job. Set the webhook URL in Portal → API Settings. If the portal requires signed payout requests, turn on "Withdrawal Request Signing".
