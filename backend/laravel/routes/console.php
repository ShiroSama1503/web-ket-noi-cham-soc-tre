<?php

use App\Services\BookingExpiryService;
use App\Services\CaregiverRatingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hủy các đơn PENDING / ACCEPTED đã quá hạn chuyển cọc mà chưa có giao dịch cọc thành công.
Artisan::command('bookings:expire-unpaid', function (BookingExpiryService $service) {
    $expired = $service->expireUnpaidBookings();

    if ($expired === []) {
        $this->info('Không có đơn nào quá hạn cọc.');

        return;
    }

    Log::info('Đã tự hủy đơn quá hạn cọc.', ['booking_ids' => $expired]);
    $this->info('Đã hủy ' . count($expired) . ' đơn quá hạn cọc: #' . implode(', #', $expired));
})->purpose('Tự hủy đơn đặt lịch quá hạn thanh toán tiền cọc');

// Đồng bộ lại điểm đánh giá trung bình / số lượt đánh giá của người giữ trẻ.
Artisan::command('ratings:recalculate', function (CaregiverRatingService $service) {
    $changed = $service->refreshAll();
    $this->info("Đã cập nhật điểm đánh giá cho {$changed} người giữ trẻ.");
})->purpose('Tính lại điểm đánh giá trung bình của người giữ trẻ');

// Cần chạy `php artisan schedule:work` (local) hoặc cron `schedule:run` mỗi phút (server).
// Không dùng withoutOverlapping(): nó cần bảng cache_locks, còn cả hai lệnh đều an toàn
// khi chạy chồng (đơn được khóa từng dòng; tính điểm là idempotent).
Schedule::command('bookings:expire-unpaid')->everyFiveMinutes();
Schedule::command('ratings:recalculate')->hourly();
