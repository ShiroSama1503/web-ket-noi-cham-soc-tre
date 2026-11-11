<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** khieu_nai.trang_thai */
enum TrangThaiKhieuNai: string
{
    use EnumHelpers;

    case MO = 'MO';
    case DANG_XU_LY = 'DANG_XU_LY';
    case DA_GIAI_QUYET = 'DA_GIAI_QUYET';

    public function label(): string
    {
        return match ($this) {
            self::MO => 'Mới mở',
            self::DANG_XU_LY => 'Đang xử lý',
            self::DA_GIAI_QUYET => 'Đã giải quyết',
        };
    }
}
