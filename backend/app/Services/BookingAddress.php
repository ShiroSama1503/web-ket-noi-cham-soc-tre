<?php

namespace App\Services;

/** Địa chỉ chăm sóc của đơn (03 §8.2 #6, §8.8; 08 §1). */
class BookingAddress
{
    public const DO_DAI_TOI_DA = 255;

    /** Gộp khoảng trắng, bỏ ký tự điều khiển, cắt 255 ký tự; chuỗi trắng → null. */
    public static function normalize(?string $diaChi): ?string
    {
        if ($diaChi === null) {
            return null;
        }

        $diaChi = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $diaChi);
        $diaChi = trim(preg_replace('/\s+/u', ' ', $diaChi));

        return $diaChi === '' ? null : mb_substr($diaChi, 0, self::DO_DAI_TOI_DA);
    }

    /** Link Google Maps không cần API key. */
    public static function mapUrl(string $diaChi): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($diaChi);
    }
}
