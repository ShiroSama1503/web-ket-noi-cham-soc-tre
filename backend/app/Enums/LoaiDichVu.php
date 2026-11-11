<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** bang_gia_dich_vu.loai_dich_vu */
enum LoaiDichVu: string
{
    use EnumHelpers;

    case CHAM_SOC = 'CHAM_SOC';
    case GIA_SU = 'GIA_SU';
    case KY_NANG = 'KY_NANG';
    case KET_HOP = 'KET_HOP';

    public function label(): string
    {
        return match ($this) {
            self::CHAM_SOC => 'Chăm sóc trẻ',
            self::GIA_SU => 'Gia sư',
            self::KY_NANG => 'Kỹ năng',
            self::KET_HOP => 'Kết hợp',
        };
    }
}
