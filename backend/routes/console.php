<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Tác vụ định kỳ (03 §8.9). Chạy local: php artisan schedule:work
*/
Schedule::command('bookings:expire-unpaid')->everyFiveMinutes()->withoutOverlapping();
