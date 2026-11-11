<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** nhat_ky_tep.loai_tep */
enum LoaiTep: string
{
    use EnumHelpers;

    case IMAGE = 'IMAGE';
    case VIDEO = 'VIDEO';
    case FILE = 'FILE';

    public function label(): string
    {
        return match ($this) {
            self::IMAGE => 'Ảnh',
            self::VIDEO => 'Video',
            self::FILE => 'Tệp',
        };
    }
}
