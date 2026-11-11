<?php

namespace App\Services;

use App\Models\NguoiDung;

/** Chuẩn hóa & kiểm tra số điện thoại (03 §2.3). */
class PhoneNumber
{
    /** "0912 345.678" → "0912345678". Chuỗi rỗng → null. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = preg_replace('/[\s.\-()]/u', '', $value);

        return $normalized === '' ? null : $normalized;
    }

    public static function isValid(string $normalized): bool
    {
        return (bool) preg_match('/^\+?\d{8,15}$/', $normalized);
    }

    /** Số đã thuộc tài khoản khác (bỏ qua chính mình khi cập nhật). */
    public static function isTaken(string $normalized, ?int $ignoreNguoiDungId = null): bool
    {
        return NguoiDung::query()
            ->where('so_dien_thoai', $normalized)
            ->when($ignoreNguoiDungId, fn ($q) => $q->whereKeyNot($ignoreNguoiDungId))
            ->exists();
    }
}
