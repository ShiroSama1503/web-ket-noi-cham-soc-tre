<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** users.role (06 §1) */
enum VaiTroAdmin: string
{
    use EnumHelpers;

    case SUPER_ADMIN = 'SUPER_ADMIN';
    case ADMIN = 'ADMIN';
    case MODERATOR = 'MODERATOR';
    case FINANCE = 'FINANCE';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::MODERATOR => 'Kiểm duyệt viên',
            self::FINANCE => 'Tài chính',
        };
    }
}
