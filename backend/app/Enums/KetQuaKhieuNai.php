<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** khieu_nai.ket_qua */
enum KetQuaKhieuNai: string
{
    use EnumHelpers;

    case GIAI_NGAN_TOAN_BO = 'GIAI_NGAN_TOAN_BO';
    case GIAI_NGAN_MOT_PHAN = 'GIAI_NGAN_MOT_PHAN';
    case HOAN_TOAN_BO = 'HOAN_TOAN_BO';

    public function label(): string
    {
        return match ($this) {
            self::GIAI_NGAN_TOAN_BO => 'Giải ngân toàn bộ',
            self::GIAI_NGAN_MOT_PHAN => 'Giải ngân một phần',
            self::HOAN_TOAN_BO => 'Hoàn toàn bộ',
        };
    }
}
