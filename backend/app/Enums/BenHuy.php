<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** don_dat_lich.ben_huy */
enum BenHuy: string
{
    use EnumHelpers;

    case PHU_HUYNH = 'PHU_HUYNH';
    case NGUOI_GIU_TRE = 'NGUOI_GIU_TRE';
    case SYSTEM = 'SYSTEM';
    case ADMIN = 'ADMIN';

    public function label(): string
    {
        return match ($this) {
            self::PHU_HUYNH => 'Phụ huynh',
            self::NGUOI_GIU_TRE => 'Người giữ trẻ',
            self::SYSTEM => 'Hệ thống',
            self::ADMIN => 'Quản trị viên',
        };
    }
}
