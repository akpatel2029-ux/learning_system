<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-change scheduled passwords every day at midnight
Schedule::command('passwords:auto-change')->dailyAt('00:01');

// Auto-sync full DB to Google Sheets every 5 minutes
Schedule::command('sheets:sync')->everyFiveMinutes()->withoutOverlapping();

// Auto-sync college exam statuses every minute (scheduled→live→closed→results_progress)
Schedule::command('exams:sync-statuses')->everyMinute()->withoutOverlapping();

// Permanently purge accounts whose 30-day restore window has expired
Artisan::command('accounts:purge-expired', function () {
    $count = \App\Http\Controllers\AccountDeletionController::purgeExpiredAccounts();
    $this->info("Purged {$count} expired account(s).");
})->purpose('Permanently delete accounts past their 30-day restore period');

Schedule::command('accounts:purge-expired')->dailyAt('02:00');
