<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Thời gian nghiệp vụ (03 §1).
 * - DB lưu UTC; nghiệp vụ và hiển thị theo APP_BUSINESS_TIMEZONE (Asia/Ho_Chi_Minh).
 * - Chuỗi người dùng gửi lên không kèm offset được hiểu là giờ Việt Nam.
 */
class BusinessTime
{
    public static function timezone(): string
    {
        return config('app.business_timezone', 'Asia/Ho_Chi_Minh');
    }

    /**
     * "2026-11-20T08:00" → 08:00 giờ VN. "2026-11-20T08:00:00+00:00" → tôn trọng offset.
     * Kết quả luôn ở múi giờ nghiệp vụ.
     */
    public static function parseInput(string $value): CarbonImmutable
    {
        $value = trim($value);

        $coOffset = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $value);

        $time = $coOffset
            ? CarbonImmutable::parse($value)
            : CarbonImmutable::parse($value, self::timezone());

        return $time->setTimezone(self::timezone());
    }

    /** Đổi sang giờ VN (để lấy thứ, giờ trong ngày, hiển thị). */
    public static function toLocal(DateTimeInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone(self::timezone());
    }

    /** Đổi sang UTC trước khi ghi/bind vào truy vấn. */
    public static function toDb(DateTimeInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->utc();
    }

    /** ISO-8601 có offset giờ VN cho API: "2026-11-20T08:00:00+07:00" (04 §1.3). */
    public static function toIso(?DateTimeInterface $time): ?string
    {
        return $time ? self::toLocal($time)->toIso8601String() : null;
    }

    /** Thứ ISO theo giờ VN: 1 = Thứ Hai … 7 = Chủ Nhật. */
    public static function thuTrongTuan(DateTimeInterface $time): int
    {
        return self::toLocal($time)->dayOfWeekIso;
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }
}
