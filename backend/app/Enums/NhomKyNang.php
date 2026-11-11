<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** danh_muc_ky_nang.nhom_ky_nang (03 §4.4) */
enum NhomKyNang: string
{
    use EnumHelpers;

    case CHAM_SOC = 'CHAM_SOC';
    case HOC_VAN = 'HOC_VAN';
    case NGOAI_NGU = 'NGOAI_NGU';
    case THE_THAO = 'THE_THAO';
    case NANG_KHIEU = 'NANG_KHIEU';
    case KHAC = 'KHAC';

    public function label(): string
    {
        return match ($this) {
            self::CHAM_SOC => 'Chăm sóc',
            self::HOC_VAN => 'Học vấn',
            self::NGOAI_NGU => 'Ngoại ngữ',
            self::THE_THAO => 'Thể thao',
            self::NANG_KHIEU => 'Năng khiếu',
            self::KHAC => 'Khác',
        };
    }
}
