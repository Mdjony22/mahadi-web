<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily Automatic Agent Commission Conversion at 12:00 AM Midnight
Schedule::command('agent:convert-commissions')->dailyAt('00:00');

// Automatic Data Retention Cleanup (activity_logs: 24h, admin_audit_logs: 3d, bet_records: 24h)
Schedule::command('logs:cleanup')
    ->hourly()
    ->name('cleanup-old-logs')
    ->withoutOverlapping()
    ->onFailure(function () {
        \Illuminate\Support\Facades\Log::error('Scheduled data retention log cleanup failed.');
    });

// Automatic payment gateway: re-verify pending deposits and poll pending payouts
Schedule::command('mhpay:reconcile')
    ->everyMinute()
    ->name('mhpay-reconcile')
    ->withoutOverlapping(10);
