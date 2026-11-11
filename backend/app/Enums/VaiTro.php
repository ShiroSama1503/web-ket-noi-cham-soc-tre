<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** Vai trò tài khoản ứng dụng (nguoi_dung.vai_tro) */
enum VaiTro: string
{
    use EnumHelpers;

    case PHU_HUYNH = 'PHU_HUYNH';
    case NGUOI_GIU_TRE = 'NGUOI_GIU_TRE';

    public function label(): string
    {
        return match ($this) {
            self::PHU_HUYNH => 'Phụ huynh',
            self::NGUOI_GIU_TRE => 'Người giữ trẻ',
        };
    }
}
