<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('seo:check-rankings')->dailyAt('07:00');
Schedule::command('hvm:send-reminders')->dailyAt('08:30');
Schedule::command('hvm:send-invoice-wa-reminders')->dailyAt('09:00');
