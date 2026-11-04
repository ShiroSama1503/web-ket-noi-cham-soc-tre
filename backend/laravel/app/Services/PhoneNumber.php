<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Chuẩn hóa và kiểm tra số điện thoại trước khi lưu vào nguoi_dung.so_dien_thoai
 * (VARCHAR(20), UNIQUE).
 */
class PhoneNumber
{
    /** Bỏ khoảng trắng, dấu chấm, gạch nối, ngoặc: "0912 345.678" -> "0912345678". */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $normalized = preg_replace('/[\s.\-()]/u', '', trim($phone));

        return $normalized === '' ? null : $normalized;
    }

    /** Chỉ gồm chữ số (có thể có dấu + ở đầu), 8–15 chữ số. */
    public static function isValid(string $normalized): bool
    {
        return (bool) preg_match('/^\+?\d{8,15}$/', $normalized);
    }

    /** Số đã được tài khoản khác sử dụng chưa (bỏ qua tài khoản $exceptUserId). */
    public static function isTaken(string $normalized, ?int $exceptUserId = null): bool
    {
        return DB::table('nguoi_dung')
            ->where('so_dien_thoai', $normalized)
            ->when($exceptUserId !== null, fn ($query) => $query->where('id', '!=', $exceptUserId))
            ->exists();
    }
}
