<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pyc:sync-google-members')
    ->hourly()
    ->timezone('Africa/Accra')
    ->withoutOverlapping();

Schedule::command('pyc:generate-monthly-dues')
    ->monthlyOn(1, '00:15')
    ->timezone('Africa/Accra')
    ->withoutOverlapping();

Schedule::command('pyc:send-birthday-wishes')
    ->dailyAt('07:00')
    ->timezone('Africa/Accra')
    ->withoutOverlapping();

Schedule::command('pyc:send-reminders')
    ->dailyAt('08:00')
    ->timezone('Africa/Accra')
    ->withoutOverlapping();

// Dispatch scheduled bulk communication campaigns when due
Schedule::command('pyc:dispatch-scheduled-campaigns')
    ->everyMinute()
    ->withoutOverlapping();

// Ensure queued notifications/retries are processed even if only a default worker or scheduler is active
Schedule::command('queue:work --queue=high_priority,notifications,bulk_notifications,default --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
