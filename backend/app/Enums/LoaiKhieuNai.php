<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** khieu_nai.loai */
enum LoaiKhieuNai: string
{
    use EnumHelpers;

    case KHONG_DEN = 'KHONG_DEN';
    case DEN_TRE = 'DEN_TRE';
    case CHAT_LUONG = 'CHAT_LUONG';
    case AN_TOAN = 'AN_TOAN';
    case PHU_HUYNH_VANG_MAT = 'PHU_HUYNH_VANG_MAT';
    case THANH_TOAN = 'THANH_TOAN';
    case KHAC = 'KHAC';

    public function label(): string
    {
        return match ($this) {
            self::KHONG_DEN => 'Người giữ trẻ không đến',
            self::DEN_TRE => 'Đến trễ',
            self::CHAT_LUONG => 'Chất lượng dịch vụ',
            self::AN_TOAN => 'An toàn',
            self::PHU_HUYNH_VANG_MAT => 'Phụ huynh vắng mặt',
            self::THANH_TOAN => 'Thanh toán',
            self::KHAC => 'Khác',
        };
    }
}
