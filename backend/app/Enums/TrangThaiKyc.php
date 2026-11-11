<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** nguoi_giu_tre.trang_thai_kyc (03 §5.1) */
enum TrangThaiKyc: string
{
    use EnumHelpers;

    case NOT_SUBMITTED = 'NOT_SUBMITTED';
    case PENDING = 'PENDING';
    case VERIFIED = 'VERIFIED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::NOT_SUBMITTED => 'Chưa nộp hồ sơ',
            self::PENDING => 'Đang chờ duyệt',
            self::VERIFIED => 'Đã xác minh',
            self::REJECTED => 'Bị từ chối',
        };
    }
}
