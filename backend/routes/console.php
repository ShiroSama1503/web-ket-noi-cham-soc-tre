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
Schedule::command('bookings:auto-complete')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('bookings:series-next-payment')->hourly()->withoutOverlapping();
Schedule::command('ratings:recalculate')->hourly()->withoutOverlapping();
Schedule::command('payments:remind')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('bookings:remind-upcoming')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('payments:reconcile')->dailyAt('01:00')->timezone('Asia/Ho_Chi_Minh');
// Dọn token Sanctum đã hết hạn quá 24 giờ — bảng personal_access_tokens không phình mãi.
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('01:30')->timezone('Asia/Ho_Chi_Minh');
