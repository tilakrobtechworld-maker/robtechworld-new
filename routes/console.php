<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatically publish due scheduled blogs every minute via Laravel Scheduler (`php artisan schedule:run`)
Schedule::command('blogs:publish-scheduled')->everyMinute()->withoutOverlapping();
