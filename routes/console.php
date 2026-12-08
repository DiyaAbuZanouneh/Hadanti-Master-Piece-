<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('nurseries:license-reminders')
    ->dailyAt('09:00')
    ->timezone('Asia/Amman');

Schedule::command('sanctum:prune-expired --hours=24')->daily();


Schedule::command('bookings:expire')->hourly()->withoutOverlapping();

Schedule::command('bookings:renew')->dailyAt('00:20')->timezone('Asia/Amman')->withoutOverlapping();

Schedule::command('bookings:complete')
    ->dailyAt('00:10')
    ->timezone('Asia/Amman');
