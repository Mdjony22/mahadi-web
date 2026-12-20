#!/usr/bin/env bash
# LAK44 production deploy (audit 2026-12-12, DevOps finding: code was deployed before its migrations).
# Run on the server from the project root AFTER the new code has been uploaded/pulled:
#   bash deploy.sh
# Order: dependencies -> migrations -> caches -> worker/FPM reload. Run it immediately after the upload: the new
# game ledger is skipped until its table exists, so callbacks keep working in the short gap before migrate.
# Prefer uploading into a fresh release dir and switching a symlink, so composer never runs on the live tree.
# Safe to re-run. It never runs migrate:fresh / rollback (migrations 2026_10_25_000004 and 000006 must
# never be rolled back in production: their down() methods lose data).
set -euo pipefail

PHP_BIN="${PHP_BIN:-php}"
cd "$(dirname "$0")"

echo "==> Composer (no dev)"
composer install --no-dev --optimize-autoloader --no-interaction

# No `artisan down`: Laravel maintenance mode would also return 503 to the game-provider callbacks and the
# payment webhooks (lost bets/settlements). The new migrations are additive, so they run while live.

echo "==> Database migrations"
$PHP_BIN artisan migrate --force

echo "==> Caches"
$PHP_BIN artisan config:cache
# route:cache intentionally skipped: routes/web.php uses closures with captured variables (verify before enabling).
$PHP_BIN artisan view:cache

echo "==> Restart queue workers (if any)"
$PHP_BIN artisan queue:restart || true

echo "==> Reload PHP-FPM so OPcache serves the new code (adjust the service name):"
echo "    sudo systemctl reload php8.4-fpm   # or restart the PHP process in your hosting panel"

echo "==> Scheduler check: this cron line MUST exist for the web user (deposits are reconciled every minute):"
echo "    * * * * * cd $(pwd) && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
echo "Done."
