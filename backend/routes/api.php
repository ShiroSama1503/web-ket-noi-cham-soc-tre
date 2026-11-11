<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DanhGiaController;
use App\Http\Controllers\Api\DonDatLichController;
use App\Http\Controllers\Api\FileRiengTuController;
use App\Http\Controllers\Api\HeThongController;
use App\Http\Controllers\Api\HoSoController;
use App\Http\Controllers\Api\KhieuNaiController;
use App\Http\Controllers\Api\LichDinhKyController;
use App\Http\Controllers\Api\NguoiGiuTre\BangGiaController;
use App\Http\Controllers\Api\NguoiGiuTre\KycController;
use App\Http\Controllers\Api\NguoiGiuTre\KyNangController;
use App\Http\Controllers\Api\NguoiGiuTre\LichLamViecController;
use App\Http\Controllers\Api\NguoiGiuTre\LichNghiController;
use App\Http\Controllers\Api\NguoiGiuTre\LichThucTeController;
use App\Http\Controllers\Api\NguoiGiuTreCongKhaiController;
use App\Http\Controllers\Api\PhuHuynh\TreNhoController;
use App\Http\Controllers\Api\VanHanhController;
use App\Http\Controllers\Api\ViController;
use App\Http\Controllers\Api\WebhookThanhToanController;
use Illuminate\Support\Facades\Route;

/*
| Chỉ khai báo route → controller (01 §8). Đặc tả: 04_API_CONTRACT.
| Endpoint riêng tư: auth:sanctum → app.role[:VAI_TRO,...].
*/

// ---- 2.1 Hệ thống & danh mục (công khai) ----------------------------------
// Không qua throttle: bộ đếm rate limit nằm trong cache DB — DB sập thì health vẫn phải trả 503 "degraded".
Route::get('/health', [HeThongController::class, 'health'])->withoutMiddleware('throttle:api');
Route::get('/skills/categories', [HeThongController::class, 'skillCategories']);
Route::get('/locations/provinces', [HeThongController::class, 'provinces']);
Route::get('/locations/wards', [HeThongController::class, 'wards']);

// ---- 2.5 Tìm kiếm người giữ trẻ (công khai) --------------------------------
Route::get('/caregivers', [NguoiGiuTreCongKhaiController::class, 'index']);
Route::get('/caregivers/compare', [NguoiGiuTreCongKhaiController::class, 'compare']);
Route::get('/caregivers/{id}', [NguoiGiuTreCongKhaiController::class, 'show'])->whereNumber('id');
Route::get('/caregivers/{id}/free-time', [NguoiGiuTreCongKhaiController::class, 'freeTime'])->whereNumber('id');

// ---- 2.2 Xác thực ----------------------------------------------------------
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login']); // giới hạn 5 lần sai xử lý trong AuthService
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->whereNumber('id')
        ->name('verification.verify');
    Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:forgot-password');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:forgot-password');

    Route::middleware(['auth:sanctum', 'app.role'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/password', [AuthController::class, 'changePassword']);
    });

    // ---- 2.3 Hồ sơ tài khoản --------------------------------------------
    Route::middleware(['auth:sanctum', 'app.role:PHU_HUYNH,NGUOI_GIU_TRE'])->group(function () {
        Route::get('/profile', [HoSoController::class, 'show']);
        Route::patch('/profile', [HoSoController::class, 'update']);
        Route::post('/avatar', [HoSoController::class, 'avatar']);
    });
});

// ---- 2.4 Hồ sơ trẻ (phụ huynh) ---------------------------------------------
Route::middleware(['auth:sanctum', 'app.role:PHU_HUYNH'])->group(function () {
    Route::get('/children', [TreNhoController::class, 'index']);
    Route::post('/children', [TreNhoController::class, 'store']);
    Route::put('/children/{id}', [TreNhoController::class, 'update'])->whereNumber('id');
    Route::delete('/children/{id}', [TreNhoController::class, 'destroy'])->whereNumber('id');
});

// ---- 2.6 Đơn đặt lịch -------------------------------------------------------
Route::middleware(['auth:sanctum', 'app.role:PHU_HUYNH'])->group(function () {
    Route::post('/bookings/quote', [DonDatLichController::class, 'quote']);
    Route::post('/bookings', [DonDatLichController::class, 'store']);
    Route::patch('/bookings/{id}/cancel', [DonDatLichController::class, 'cancel'])->whereNumber('id');
    Route::post('/bookings/{id}/pay', [DonDatLichController::class, 'pay'])->whereNumber('id');
    Route::patch('/bookings/{id}/confirm-completion', [DonDatLichController::class, 'confirmCompletion'])->whereNumber('id');
    Route::post('/recurring-bookings/{id}/pay', [LichDinhKyController::class, 'pay'])->whereNumber('id');
    Route::get('/recurring-bookings/{id}/cancel-preview', [LichDinhKyController::class, 'cancelPreview'])->whereNumber('id');
    Route::patch('/recurring-bookings/{id}/cancel', [LichDinhKyController::class, 'cancel'])->whereNumber('id');
    Route::patch('/wallet/refund-preference', [ViController::class, 'refundPreference']);

    // ---- 2.11 Lịch sử hợp đồng & đánh giá (chỉ phụ huynh — chốt 11/11/2026) ---
    Route::get('/contracts', [DanhGiaController::class, 'contracts']);
    Route::post('/bookings/{id}/review', [DanhGiaController::class, 'reviewBooking'])->whereNumber('id');
    Route::post('/recurring-bookings/{id}/review', [DanhGiaController::class, 'reviewSeries'])->whereNumber('id');
});
Route::middleware(['auth:sanctum', 'app.role:PHU_HUYNH,NGUOI_GIU_TRE'])->group(function () {
    Route::get('/bookings', [DonDatLichController::class, 'index']);
    Route::get('/bookings/{id}', [DonDatLichController::class, 'show'])->whereNumber('id');
    Route::get('/recurring-bookings', [LichDinhKyController::class, 'index']);
    Route::get('/recurring-bookings/{id}', [LichDinhKyController::class, 'show'])->whereNumber('id');
    Route::get('/bookings/{id}/cancel-preview', [DonDatLichController::class, 'cancelPreview'])->whereNumber('id');
    Route::post('/bookings/{id}/disputes', [KhieuNaiController::class, 'store'])->whereNumber('id');
    Route::post('/bookings/{id}/report-no-show', [KhieuNaiController::class, 'reportNoShow'])->whereNumber('id');
    Route::get('/disputes/{id}', [KhieuNaiController::class, 'show'])->whereNumber('id');
    Route::post('/disputes/{id}/response', [KhieuNaiController::class, 'response'])->whereNumber('id');

    // ---- 2.7 Ví --------------------------------------------------------------
    Route::get('/wallet', [ViController::class, 'show']);
    Route::get('/wallet/transactions', [ViController::class, 'transactions']);
    Route::post('/wallet/withdraw', [ViController::class, 'withdraw']);
    Route::patch('/wallet/bank-account', [ViController::class, 'bankAccount']);

    Route::get('/reviews/mine', [DanhGiaController::class, 'mine']);

    // ---- 2.8 Nhật ký ca làm ----------------------------------------------------
    Route::get('/daily-logs', [VanHanhController::class, 'dailyLogs']);

    // ---- 2.12 Trò chuyện -------------------------------------------------------
    Route::get('/conversations', [VanHanhController::class, 'conversations']);
    Route::post('/conversations', [VanHanhController::class, 'openConversation']);
    Route::get('/conversations/{id}/messages', [VanHanhController::class, 'messages'])->whereNumber('id');
    Route::post('/conversations/{id}/messages', [VanHanhController::class, 'sendMessage'])->whereNumber('id')->middleware('throttle:60,1');
    Route::patch('/conversations/{id}/read', [VanHanhController::class, 'readConversation'])->whereNumber('id');

    // ---- 2.13 Thông báo --------------------------------------------------------
    Route::get('/notifications', [VanHanhController::class, 'notifications']);
    Route::patch('/notifications/read-all', [VanHanhController::class, 'readAllNotifications']);
    Route::patch('/notifications/{id}/read', [VanHanhController::class, 'readNotification'])->whereNumber('id');
});
Route::middleware(['auth:sanctum', 'app.role:NGUOI_GIU_TRE'])->group(function () {
    Route::patch('/bookings/{id}/status', [DonDatLichController::class, 'updateStatus'])->whereNumber('id');
    Route::get('/bookings/{id}/family-profile', [DonDatLichController::class, 'familyProfile'])->whereNumber('id');
    Route::patch('/recurring-bookings/{id}/accept', [LichDinhKyController::class, 'accept'])->whereNumber('id');
    Route::patch('/recurring-bookings/{id}/reject', [LichDinhKyController::class, 'reject'])->whereNumber('id');
    Route::patch('/bookings/{id}/caregiver-cancel', [DonDatLichController::class, 'caregiverCancel'])->whereNumber('id');
    Route::patch('/bookings/{id}/start', [DonDatLichController::class, 'start'])->whereNumber('id');
    Route::patch('/bookings/{id}/finish', [DonDatLichController::class, 'finish'])->whereNumber('id');
    Route::post('/daily-logs', [VanHanhController::class, 'storeDailyLog']);
    Route::get('/caregiver/earnings', [VanHanhController::class, 'earnings']);
});

// ---- 2.7 Webhook thanh toán (mô phỏng) — xác thực bằng X-Webhook-Secret -----
Route::post('/payments/webhook', WebhookThanhToanController::class);

// ---- 2.9 Người giữ trẻ -----------------------------------------------------
Route::middleware(['auth:sanctum', 'app.role:NGUOI_GIU_TRE'])->prefix('caregiver')->group(function () {
    Route::get('/profile', [HoSoController::class, 'show']);

    Route::post('/skills', [KyNangController::class, 'store']);
    Route::put('/skills/{id}', [KyNangController::class, 'update'])->whereNumber('id');
    Route::delete('/skills/{id}', [KyNangController::class, 'destroy'])->whereNumber('id');

    Route::get('/services', [BangGiaController::class, 'index']);
    Route::post('/services', [BangGiaController::class, 'store']);
    Route::put('/services/{id}', [BangGiaController::class, 'update'])->whereNumber('id');

    Route::get('/work-schedule', [LichLamViecController::class, 'show']);
    Route::put('/work-schedule', [LichLamViecController::class, 'update']);

    Route::get('/calendar', LichThucTeController::class);

    Route::get('/blocked-times', [LichNghiController::class, 'index']);
    Route::post('/blocked-times', [LichNghiController::class, 'store']);
    Route::delete('/blocked-times/{id}', [LichNghiController::class, 'destroy'])->whereNumber('id');

    Route::get('/kyc', [KycController::class, 'show']);
    Route::post('/kyc', [KycController::class, 'store']);
});

// ---- 2.14 File riêng tư ----------------------------------------------------
// URL chỉ do PrivateFileService::signedUrl() sinh ra sau khi đã kiểm tra quyền.
Route::get('/files/private/{path}', [FileRiengTuController::class, 'show'])
    ->where('path', '.*')
    ->middleware('signed')
    ->name('files.private');
