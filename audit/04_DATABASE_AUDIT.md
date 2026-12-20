# 04 — Database Audit

Method: review of 48 migration files, the models and the query code. **No database was connected to and nothing was modified.** The production schema was not inspected live: findings are based on migrations, and the live schema may differ (see "manual verification").

## DB-01 — Bet records deleted after 24 hours; admin audit log after 3 days

- **Severity:** HIGH — CONFIRMED (code)
- **Files:**
  - `app/Console/Commands/CleanupOldLogsCommand.php:36-57`: `activity_logs` 24 h, `admin_audit_logs` 3 days, **`bet_records` 24 h**
  - `routes/console.php`: scheduled `hourly()`
- **Impact:**
  1. **Financial integrity.** Callback idempotency finds the original bet in `bet_records` (`SoftApiService.php:1254-1309, 1405-1458`). Once the row is deleted, a late provider refund, rollback or settlement is treated as new: a refund is credited again, and a settlement computes `win − bet` as if the stake had never been taken.
  2. VIP cashback (`VipCashbackService.php:77`) and referral bet commissions depend on bet history.
  3. **Audit/compliance.** Admin balance adjustments (`AdminAuditLog`, `AdminUserController.php:322-333`) vanish after 3 days, so fraud by staff cannot be investigated.
- **Fix:** Stop deleting `bet_records` and `admin_audit_logs`. If size is the issue, archive them to cold tables or partitions after 90+ days, keeping at least the unique serial number for idempotency.
- **Priority:** P0 (disable the deletion of these two tables).

## DB-02 — No unique constraint guarding idempotency keys

- **Severity:** MEDIUM — CONFIRMED (migrations)
- **Files:**
  - `bet_records.serial_number`: `->index()` only (`2026_08_17_000002_...:22`)
  - `live_bets.serial_number`: index only (`2026_10_25_000003_...:28`)
  - `deposit_requests.transaction_id`: no unique index (`2026_01_01_000001_...:177`; `2026_10_25_000005` adds a plain index). Uniqueness is checked only by the validator (`PlayerApiController.php:572`).
- **Impact:** Two concurrent requests with the same provider serial or the same mobile-banking TrxID can both pass. For callbacks this is partly mitigated by the per-player row lock, but only when the player resolves. Duplicate deposit claims for one TrxID are possible under concurrency.
- **Fix:** Add `UNIQUE(deposit_requests.transaction_id)` and `UNIQUE(bet_records.serial_number)` once existing duplicates have been resolved (check first with `SELECT … GROUP BY … HAVING COUNT(*)>1`).
- **Priority:** P1.

## DB-03 — Read-modify-write on balances without a row lock (lost updates)

- **Severity:** MEDIUM — CONFIRMED (code)
- **Files:**
  - `AdminController.php:1030`: `Player::find(...)` without `lockForUpdate()` inside the withdrawal refund transaction
  - deposit approval: `AdminController.php:~560-571`
  - `AdminAgentController.php:210-230`: `adjustBalance` mutates an un-locked `$agent`
- **Impact:** A concurrent game callback (which does lock) and an admin refund can overwrite each other's balance, so money appears or disappears.
- **Fix:** `Player::whereKey($id)->lockForUpdate()->first()` in every money transaction, or atomic `increment()`/`decrement()`.
- **Priority:** P1.

## DB-04 — Referential integrity weakened

- **Severity:** MEDIUM — CONFIRMED (migrations)
- **Evidence:**
  - About 40 FK definitions across the migrations, but key financial tables rely on soft references by `username` (`AgentTransaction::target_user_identifier`, account matching in the callback).
  - FKs were explicitly dropped: `agent_transactions.agent_id` (`2026_10_30_030006`) and `players.referral_account_id` (`2026_10_26_000001:154`).
  - `wallets.user_id` is joined against both `users.id` and `players.id` (CQ-01).
- **Impact:** Orphaned and mismatched financial rows; reconciliation needs username joins.
- **Fix:** Add `player_id` FKs to `transactions`, `bet_records`, `deposit_requests`, `withdrawal_requests` and `agent_transactions`, after cleaning orphans.
- **Priority:** P2.

## DB-05 — Migrations seed live accounts with money and default passwords

- **Severity:** HIGH — CONFIRMED (code); production state POTENTIAL
- **File:** `database/migrations/2026_08_07_000001_create_separate_module_tables.php:179-232`
- **Explanation:** When the tables are empty, the migration inserts `admin` (auto super-admin), `agent1` (balance ৳5,000), `player1` (balance ৳1,000) and `clear1`, all with the same short numeric password.
- **Fix:** Check on production that these accounts were removed or re-passworded and that their balances are legitimate. Move the seeding into a dev-only seeder.
- **Priority:** P0 (verify).

## DB-06 — Secrets stored in plain text in the `settings` table

- **Severity:** MEDIUM — CONFIRMED (code)
- **Explanation:** Provider token/secret (`game_provider_api_token`, `game_provider_api_secret`), SMS API keys, Telegram bot token and Firebase config are read through `Setting::get()` from the `settings` table as plain text. Any SQL dump, including those in `database/backups`, carries them.
- **Fix:** Store them with Laravel's `encrypted` cast, or move them to `.env`.
- **Priority:** P2.

## DB-07 — Database also carries cache, session and queue load

- **Severity:** LOW — CONFIRMED (`.env`)
- **Explanation:** `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, so every request writes sessions and every `Cache::put` in the callback (`SoftApiService.php:1465-1466`) is an SQL write. Settings are cached per request (`Setting::getAllSettings`).
- **Fix:** Use Redis for cache, session and locks (Redis variables are already present in `.env`).
- **Priority:** P2.

## DB-08 — Backup strategy

- **Severity:** MEDIUM — CONFIRMED
- **Evidence:**
  - Only ad-hoc dumps: `database/backups/lak44_pre_refactor_20261025.sql`, `lak44_pre_restructuring_20261025.sql`. These are UTF-16 MariaDB 10.4 dumps from a Windows localhost, so their relation to production is unknown.
  - `storage/backups/financial_tables_backup_2026_10_29_214726.sql`.
  - `scratch/create_backup.php`.
  - No scheduled backup job and no restore procedure in the repository.
- **Fix:** Automated, encrypted, off-host daily backups with point-in-time recovery (binlog), plus a restore drill. Remove dumps from the application tree.
- **Priority:** P1.

## DB-09 — Positive observations

- Monetary columns use `decimal(…,2)`.
- Performance indexes were added (`2026_10_10_000001`, `2026_10_25_000005`, `2026_10_29_000003`).
- Composite rolling-window index for OTP (`2026_10_26_400001`).
- `two_factor_secret` and recovery codes are encrypted; `security_pin` and passwords are hashed.
- Money-moving code mostly runs inside `DB::transaction` with `lockForUpdate`.

## Manual verification needed (live DB, read-only)

1. Run `SHOW CREATE TABLE` for `players`, `bet_records`, `deposit_requests`, `transactions` and `wallets`, and compare with the migrations.
2. Check whether `admin` / `agent1` / `player1` exist, and their balances and last logins.
3. Look for duplicate TrxIDs and serial numbers.
4. Look for balance drift between `players.balance` and `users.balance` / `wallets.balance`, and between balances and the sum of the transaction ledger.
5. Check the DB user's privileges (the app should not hold `SUPER` / `FILE` / DDL in production).
