<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Menjalankan antrean (queue) setiap menit melalui Cron Job
\Illuminate\Support\Facades\Schedule::command('queue:work --stop-when-empty')
    ->everyMinute()
    ->withoutOverlapping();
