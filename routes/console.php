<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('fss:backup-scheduler-data')->dailyAt('01:00')->timezone('Asia/Manila')->withoutOverlapping();
Schedule::command('fss:backup-full-database')->dailyAt('01:30')->timezone('Asia/Manila')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
