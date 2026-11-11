<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** nhat_ky_ca_lam.loai_nhat_ky (03 §10) */
enum LoaiNhatKy: string
{
    use EnumHelpers;

    case BAT_DAU_CA = 'BAT_DAU_CA';
    case CAP_NHAT = 'CAP_NHAT';
    case AN_UONG = 'AN_UONG';
    case HOC_TAP = 'HOC_TAP';
    case SUC_KHOE = 'SUC_KHOE';
    case KET_THUC_CA = 'KET_THUC_CA';
    case KHAC = 'KHAC';

    public function label(): string
    {
        return match ($this) {
            self::BAT_DAU_CA => 'Bắt đầu ca',
            self::CAP_NHAT => 'Cập nhật',
            self::AN_UONG => 'Bữa ăn',
            self::HOC_TAP => 'Học tập',
            self::SUC_KHOE => 'Sức khỏe',
            self::KET_THUC_CA => 'Kết thúc ca',
            self::KHAC => 'Khác',
        };
    }
}
