<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** tre_nho.gioi_tinh */
enum GioiTinh: string
{
    use EnumHelpers;

    case NAM = 'NAM';
    case NU = 'NU';
    case KHAC = 'KHAC';
    case CHUA_RO = 'CHUA_RO';

    public function label(): string
    {
        return match ($this) {
            self::NAM => 'Nam',
            self::NU => 'Nữ',
            self::KHAC => 'Khác',
            self::CHUA_RO => 'Chưa rõ',
        };
    }
}
