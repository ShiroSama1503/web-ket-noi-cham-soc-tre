<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** ky_nang_nguoi_giu_tre.muc_do (03 §3.3) */
enum MucDoKyNang: string
{
    use EnumHelpers;

    case CO_BAN = 'CO_BAN';
    case TRUNG_CAP = 'TRUNG_CAP';
    case NANG_CAO = 'NANG_CAO';
    case CHUYEN_NGHIEP = 'CHUYEN_NGHIEP';

    public function label(): string
    {
        return match ($this) {
            self::CO_BAN => 'Cơ bản',
            self::TRUNG_CAP => 'Trung cấp',
            self::NANG_CAO => 'Nâng cao',
            self::CHUYEN_NGHIEP => 'Chuyên nghiệp',
        };
    }
}
