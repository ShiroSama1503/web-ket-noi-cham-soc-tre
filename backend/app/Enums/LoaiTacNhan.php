<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** lich_su_trang_thai_don.loai_tac_nhan */
enum LoaiTacNhan: string
{
    use EnumHelpers;

    case USER = 'USER';
    case ADMIN = 'ADMIN';
    case SYSTEM = 'SYSTEM';

    public function label(): string
    {
        return match ($this) {
            self::USER => 'Người dùng',
            self::ADMIN => 'Quản trị viên',
            self::SYSTEM => 'Hệ thống',
        };
    }
}
