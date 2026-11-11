<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** giao_dich_thanh_toan.loai_giao_dich (09 §9.1) */
enum LoaiGiaoDich: string
{
    use EnumHelpers;

    case DAT_COC = 'DAT_COC';
    case THANH_TOAN_CON_LAI = 'THANH_TOAN_CON_LAI';
    case THANH_TOAN_TOAN_BO = 'THANH_TOAN_TOAN_BO';
    case HOAN_TIEN = 'HOAN_TIEN';
    case GIAI_NGAN = 'GIAI_NGAN';
    case PHI_NEN_TANG = 'PHI_NEN_TANG';
    case BOI_THUONG_HUY = 'BOI_THUONG_HUY';
    case RUT_TIEN = 'RUT_TIEN';
    case NAP_VI = 'NAP_VI';

    public function label(): string
    {
        return match ($this) {
            self::DAT_COC => 'Đặt cọc',
            self::THANH_TOAN_CON_LAI => 'Thanh toán phần còn lại',
            self::THANH_TOAN_TOAN_BO => 'Thanh toán toàn bộ',
            self::HOAN_TIEN => 'Hoàn tiền',
            self::GIAI_NGAN => 'Giải ngân',
            self::PHI_NEN_TANG => 'Phí nền tảng',
            self::BOI_THUONG_HUY => 'Bồi thường hủy',
            self::RUT_TIEN => 'Rút tiền',
            self::NAP_VI => 'Nạp ví',
        };
    }
}
