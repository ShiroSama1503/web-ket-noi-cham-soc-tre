<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** don_dat_lich.trang_thai (03 §8.6) — nhãn phía phụ huynh */
enum TrangThaiDon: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case ACCEPTED = 'ACCEPTED';
    case CONFIRMED = 'CONFIRMED';
    case REJECTED = 'REJECTED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case WAITING_PARENT_CONFIRMATION = 'WAITING_PARENT_CONFIRMATION';
    case DISPUTED = 'DISPUTED';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Chờ người giữ trẻ xác nhận',
            self::ACCEPTED => 'Đã nhận, chờ thanh toán',
            self::CONFIRMED => 'Đã giữ chỗ',
            self::REJECTED => 'Bị từ chối',
            self::IN_PROGRESS => 'Đang diễn ra',
            self::WAITING_PARENT_CONFIRMATION => 'Chờ bạn xác nhận hoàn tất',
            self::DISPUTED => 'Đang xử lý khiếu nại',
            self::COMPLETED => 'Hoàn thành',
            self::CANCELLED => 'Đã hủy',
        };
    }

    /** Nhãn phía người giữ trẻ (03 §8.6). */
    public function labelNguoiGiuTre(): string
    {
        return match ($this) {
            self::PENDING => 'Chờ xử lý',
            self::ACCEPTED => 'Đã chấp nhận — chờ phụ huynh thanh toán',
            self::CONFIRMED => 'Đã giữ chỗ',
            self::REJECTED => 'Đã từ chối',
            self::IN_PROGRESS => 'Đang trong ca',
            self::WAITING_PARENT_CONFIRMATION => 'Chờ phụ huynh xác nhận',
            self::DISPUTED => 'Đang có khiếu nại',
            self::COMPLETED => 'Hoàn thành — đã nhận tiền',
            self::CANCELLED => 'Đã hủy',
        };
    }

    /** Màu Tailwind/Filament dùng chung FE + admin (03 §8.6). */
    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'orange',
            self::ACCEPTED => 'teal',
            self::CONFIRMED => 'emerald',
            self::IN_PROGRESS => 'blue',
            self::WAITING_PARENT_CONFIRMATION => 'indigo',
            self::DISPUTED => 'amber',
            self::REJECTED => 'rose',
            self::COMPLETED, self::CANCELLED => 'slate',
        };
    }

    /** Đơn còn "sống": chặn xóa hồ sơ trẻ (03 §3.4). */
    public static function dangHoatDong(): array
    {
        return [self::PENDING, self::ACCEPTED, self::CONFIRMED, self::IN_PROGRESS, self::WAITING_PARENT_CONFIRMATION];
    }

    /** Đơn chiếm lịch người giữ trẻ — khớp WHERE của ràng buộc EXCLUDE don_dat_lich_khong_trung_lich. */
    public static function giuLich(): array
    {
        return [self::ACCEPTED, self::CONFIRMED, self::IN_PROGRESS, self::WAITING_PARENT_CONFIRMATION];
    }
}
