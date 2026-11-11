<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FileRiengTuController;
use App\Http\Controllers\Api\HeThongController;
use App\Http\Controllers\Api\NguoiGiuTre\KycController;
use Illuminate\Support\Facades\Route;

/*
| Chỉ khai báo route → controller (01 §8). Đặc tả: 04_API_CONTRACT.
| Endpoint riêng tư: auth:sanctum → app.role[:VAI_TRO,...].
*/

// ---- 2.1 Hệ thống & danh mục (công khai) ----------------------------------
Route::get('/health', [HeThongController::class, 'health']);
Route::get('/skills/categories', [HeThongController::class, 'skillCategories']);
Route::get('/locations/provinces', [HeThongController::class, 'provinces']);
Route::get('/locations/wards', [HeThongController::class, 'wards']);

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
});

// ---- 2.9 Người giữ trẻ -----------------------------------------------------
Route::middleware(['auth:sanctum', 'app.role:NGUOI_GIU_TRE'])->prefix('caregiver')->group(function () {
    Route::get('/kyc', [KycController::class, 'show']);
    Route::post('/kyc', [KycController::class, 'store']);
});

// ---- 2.14 File riêng tư ----------------------------------------------------
// URL chỉ do PrivateFileService::signedUrl() sinh ra sau khi đã kiểm tra quyền.
Route::get('/files/private/{path}', [FileRiengTuController::class, 'show'])
    ->where('path', '.*')
    ->middleware('signed')
    ->name('files.private');
