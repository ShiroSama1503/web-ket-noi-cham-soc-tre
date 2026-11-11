<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** bang_cap_xac_thuc.loai_giay_to */
enum LoaiGiayTo: string
{
    use EnumHelpers;

    case CCCD_MAT_TRUOC = 'CCCD_MAT_TRUOC';
    case CCCD_MAT_SAU = 'CCCD_MAT_SAU';
    case BANG_CAP = 'BANG_CAP';
    case CHUNG_CHI = 'CHUNG_CHI';
    case LY_LICH = 'LY_LICH';
    case KHAC = 'KHAC';

    public function label(): string
    {
        return match ($this) {
            self::CCCD_MAT_TRUOC => 'CCCD mặt trước',
            self::CCCD_MAT_SAU => 'CCCD mặt sau',
            self::BANG_CAP => 'Bằng cấp',
            self::CHUNG_CHI => 'Chứng chỉ',
            self::LY_LICH => 'Lý lịch',
            self::KHAC => 'Khác',
        };
    }
}
