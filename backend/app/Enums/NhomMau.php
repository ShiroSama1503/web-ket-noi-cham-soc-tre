<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** tre_nho.nhom_mau */
enum NhomMau: string
{
    use EnumHelpers;

    case A = 'A';
    case B = 'B';
    case AB = 'AB';
    case O = 'O';
    case CHUA_RO = 'CHUA_RO';

    public function label(): string
    {
        return match ($this) {
            self::A => 'A',
            self::B => 'B',
            self::AB => 'AB',
            self::O => 'O',
            self::CHUA_RO => 'Chưa rõ',
        };
    }
}
