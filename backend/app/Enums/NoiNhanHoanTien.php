<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** phu_huynh.noi_nhan_hoan_tien (09 §5.3) */
enum NoiNhanHoanTien: string
{
    use EnumHelpers;

    case VI = 'VI';
    case NGAN_HANG = 'NGAN_HANG';

    public function label(): string
    {
        return match ($this) {
            self::VI => 'Ví CareNest',
            self::NGAN_HANG => 'Tài khoản ngân hàng',
        };
    }
}
