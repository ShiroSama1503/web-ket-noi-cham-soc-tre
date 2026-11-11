<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** nguoi_dung.trang_thai */
enum TrangThaiTaiKhoan: string
{
    use EnumHelpers;

    case ACTIVE = 'ACTIVE';
    case SUSPENDED = 'SUSPENDED';
    case INACTIVE = 'INACTIVE';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Đang hoạt động',
            self::SUSPENDED => 'Tạm khóa',
            self::INACTIVE => 'Ngừng hoạt động',
        };
    }
}
