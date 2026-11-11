<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** giao_dich_thanh_toan.trang_thai */
enum TrangThaiGiaoDich: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case SUCCEEDED = 'SUCCEEDED';
    case FAILED = 'FAILED';
    case REFUNDED = 'REFUNDED';
    case CANCELLED = 'CANCELLED';
    case CHUA_XAC_DINH = 'CHUA_XAC_DINH';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Đang chờ',
            self::SUCCEEDED => 'Thành công',
            self::FAILED => 'Thất bại',
            self::REFUNDED => 'Đã hoàn',
            self::CANCELLED => 'Đã hủy',
            self::CHUA_XAC_DINH => 'Chưa xác định',
        };
    }
}
