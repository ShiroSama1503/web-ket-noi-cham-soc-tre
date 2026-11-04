<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Chuyển đổi thời gian giữa giờ nghiệp vụ (giờ Việt Nam) và UTC.
 *
 * - Giờ người dùng nhập không kèm múi giờ được hiểu là giờ nghiệp vụ.
 * - Giá trị đưa vào câu truy vấn luôn ở dạng ISO 8601 có offset,
 *   để PostgreSQL không phải phụ thuộc vào timezone của session.
 * - Thứ trong tuần và giờ trong ngày (so với lịch rảnh) luôn tính
 *   theo giờ nghiệp vụ.
 */
class BusinessTime
{
    public static function timezone(): string
    {
        return (string) config('app.business_timezone', 'Asia/Ho_Chi_Minh');
    }

    /** Đọc giờ người dùng nhập; trả về Carbon theo giờ nghiệp vụ. */
    public static function parseInput(string $value): Carbon
    {
        return Carbon::parse($value, self::timezone())->setTimezone(self::timezone());
    }

    /** Đọc giá trị TIMESTAMPTZ từ DB và đổi sang giờ nghiệp vụ. */
    public static function toLocal(DateTimeInterface|string $value): Carbon
    {
        return Carbon::parse($value)->setTimezone(self::timezone());
    }

    /** Giá trị an toàn để bind vào cột TIMESTAMPTZ. */
    public static function toDb(DateTimeInterface $value): string
    {
        return Carbon::instance($value)->toIso8601String();
    }
}
