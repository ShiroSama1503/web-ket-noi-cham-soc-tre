<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** don_dat_lich.phuong_thuc_thanh_toan */
enum PhuongThucThanhToan: string
{
    use EnumHelpers;

    case COC = 'COC';
    case TOAN_BO = 'TOAN_BO';

    public function label(): string
    {
        return match ($this) {
            self::COC => 'Đặt cọc',
            self::TOAN_BO => 'Thanh toán toàn bộ',
        };
    }
}
