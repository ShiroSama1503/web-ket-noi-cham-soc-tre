<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;

/**
 * Địa chỉ chăm sóc của từng đơn (don_dat_lich.dia_chi_cham_soc).
 *
 * Cột được thêm bởi database/migrations/2026_11_05_add_dia_chi_cham_soc_to_don_dat_lich.sql.
 * Trong lúc migration chưa được chạy trên Supabase, backend vẫn hoạt động theo cách cũ:
 * ghi địa chỉ vào dòng đầu của ghi chú, và đọc lại từ ghi chú / hồ sơ phụ huynh.
 * TODO: khi migration đã chạy ở mọi môi trường, bỏ nhánh dự phòng (columnExists / fromNote).
 */
class BookingAddress
{
    public const MAX_LENGTH = 255;

    public const NOTE_PREFIX = 'Địa chỉ chăm sóc: ';

    private static ?bool $columnExists = null;

    /** Bảng don_dat_lich đã có cột dia_chi_cham_soc chưa (nhớ kết quả trong request). */
    public static function columnExists(): bool
    {
        return self::$columnExists ??= Schema::hasColumn('don_dat_lich', 'dia_chi_cham_soc');
    }

    /** Chuẩn hóa địa chỉ nhập vào: gộp khoảng trắng, cắt độ dài theo cột. */
    public static function normalize(?string $address): ?string
    {
        if ($address === null) {
            return null;
        }

        $normalized = trim((string) preg_replace('/\s+/u', ' ', $address));

        return $normalized === '' ? null : mb_substr($normalized, 0, self::MAX_LENGTH);
    }

    /** Đọc địa chỉ từ dòng "Địa chỉ chăm sóc: ..." trong ghi chú (đơn tạo theo cách cũ). */
    public static function fromNote(?string $note): ?string
    {
        if (! $note || ! preg_match('/Địa chỉ chăm sóc:\s*(.+)/u', $note, $matches)) {
            return null;
        }

        return self::normalize($matches[1]);
    }

    /**
     * Địa chỉ của đơn: ưu tiên địa chỉ đã lưu theo đơn, sau đó ghi chú cũ,
     * cuối cùng là địa chỉ hiện tại trong hồ sơ phụ huynh.
     */
    public static function resolve(object $booking, ?string $profileAddress): ?string
    {
        return self::normalize($booking->dia_chi_cham_soc ?? null)
            ?? self::fromNote($booking->ghi_chu_yeu_cau ?? null)
            ?? self::normalize($profileAddress);
    }

    /** Link Google Maps tìm theo địa chỉ (không cần API key). */
    public static function mapUrl(?string $address): ?string
    {
        return $address
            ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address)
            : null;
    }
}
