<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rekap minggu lalu dikirim setiap Senin pukul 07.00 (zona waktu aplikasi: Asia/Jakarta).
Schedule::command('recaps:weekly')->weeklyOn(1, '07:00');