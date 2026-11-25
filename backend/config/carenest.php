<?php

/*
| Tham số nghiệp vụ CareNest. Ý nghĩa: 03_NGHIEP_VU, 09_THANH_TOAN_ESCROW §9.3.
| Code chỉ đọc qua config('carenest.*'), không gọi env() trực tiếp.
*/

return [

    // 04 §3 — giới hạn request API / phút / người dùng (hoặc / IP khi chưa đăng nhập). E2E chạy rất nhanh nên có thể nâng tạm.
    'api_rate_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 120),

    'booking' => [
        'series_max_weeks' => (int) env('BOOKING_SERIES_MAX_WEEKS', 12),
        'min_minutes' => (int) env('BOOKING_MIN_MINUTES', 60),
        'deposit_percent' => (float) env('BOOKING_DEPOSIT_PERCENT', 30),
        'deposit_deadline_hours' => (int) env('BOOKING_DEPOSIT_DEADLINE_HOURS', 24),
        'balance_due_hours' => (int) env('BOOKING_BALANCE_DUE_HOURS', 2),
        'series_payment_weeks' => (int) env('BOOKING_SERIES_PAYMENT_WEEKS', 4),
        'no_show_report_after_minutes' => (int) env('NO_SHOW_REPORT_AFTER_MINUTES', 30),
    ],

    'escrow' => [
        'complaint_hours' => (int) env('ESCROW_COMPLAINT_HOURS', 24),
        'platform_fee_percent' => (float) env('PLATFORM_FEE_PERCENT', 10),
    ],

    'cancel' => [
        'free_hours' => (int) env('CANCEL_FREE_HOURS', 24),
        'late_hours' => (int) env('CANCEL_LATE_HOURS', 4),
        'fee_late_percent' => (float) env('CANCEL_FEE_LATE_PERCENT', 15),
        'fee_very_late_percent' => (float) env('CANCEL_FEE_VERY_LATE_PERCENT', 30),
    ],

    'wallet' => [
        'withdraw_min_amount' => (int) env('WITHDRAW_MIN_AMOUNT', 10000),
    ],

    'payment' => [
        'bank_name' => env('BOOKING_PAYMENT_BANK_NAME', 'Vietcombank'),
        'bank_bin' => env('BOOKING_PAYMENT_BANK_BIN', '970436'),
        'account_number' => env('BOOKING_PAYMENT_ACCOUNT_NUMBER', '9332897886'),
        'account_name' => env('BOOKING_PAYMENT_ACCOUNT_NAME', 'HA TUAN PHONG'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
    ],
];
