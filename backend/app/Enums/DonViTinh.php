<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** bang_gia_dich_vu.don_vi_tinh */
enum DonViTinh: string
{
    use EnumHelpers;

    case THEO_GIO = 'THEO_GIO';
    case THEO_NGAY = 'THEO_NGAY';
    case THEO_BUOI = 'THEO_BUOI';

    public function label(): string
    {
        return match ($this) {
            self::THEO_GIO => 'Theo giờ',
            self::THEO_NGAY => 'Theo ngày',
            self::THEO_BUOI => 'Theo buổi',
        };
    }
}
