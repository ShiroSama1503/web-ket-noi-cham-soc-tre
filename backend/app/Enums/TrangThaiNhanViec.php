<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** nguoi_giu_tre.trang_thai_nhan_viec (03 §7.1) */
enum TrangThaiNhanViec: string
{
    use EnumHelpers;

    case DANG_NHAN = 'DANG_NHAN';
    case TAM_NGUNG = 'TAM_NGUNG';

    public function label(): string
    {
        return match ($this) {
            self::DANG_NHAN => 'Đang nhận việc',
            self::TAM_NGUNG => 'Tạm ngưng nhận việc',
        };
    }
}
