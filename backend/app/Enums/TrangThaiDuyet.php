<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** bang_cap_xac_thuc.trang_thai_duyet */
enum TrangThaiDuyet: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Chờ duyệt',
            self::APPROVED => 'Đã duyệt',
            self::REJECTED => 'Bị từ chối',
        };
    }
}
