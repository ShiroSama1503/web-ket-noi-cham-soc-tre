<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** don_dat_lich.trang_thai_tam_giu (03 §8.6) */
enum TrangThaiTamGiu: string
{
    use EnumHelpers;

    case CHUA_THANH_TOAN = 'CHUA_THANH_TOAN';
    case DA_COC = 'DA_COC';
    case DA_THANH_TOAN_DU = 'DA_THANH_TOAN_DU';
    case CHO_GIAI_NGAN = 'CHO_GIAI_NGAN';
    case TRANH_CHAP = 'TRANH_CHAP';
    case DA_GIAI_NGAN = 'DA_GIAI_NGAN';
    case GIAI_NGAN_MOT_PHAN = 'GIAI_NGAN_MOT_PHAN';
    case DA_HOAN_TIEN = 'DA_HOAN_TIEN';
    case DA_XU_LY_HUY = 'DA_XU_LY_HUY';

    public function label(): string
    {
        return match ($this) {
            self::CHUA_THANH_TOAN => 'Chờ thanh toán',
            self::DA_COC => 'Đã cọc',
            self::DA_THANH_TOAN_DU => 'Đã thanh toán đủ',
            self::CHO_GIAI_NGAN => 'CareNest đang giữ tiền',
            self::TRANH_CHAP => 'Đang tạm giữ do khiếu nại',
            self::DA_GIAI_NGAN => 'Đã chuyển cho người giữ trẻ',
            self::GIAI_NGAN_MOT_PHAN => 'Đã giải quyết khiếu nại',
            self::DA_HOAN_TIEN => 'Đã hoàn tiền',
            self::DA_XU_LY_HUY => 'Đã xử lý hủy',
        };
    }
}
