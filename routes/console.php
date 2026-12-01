<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tarik data kWh otomatis setiap 5 menit dari semua Power Meter aktif
Schedule::command('app:fetch-kwh-data')
    ->everyFiveMinutes()
    ->withoutOverlapping();
