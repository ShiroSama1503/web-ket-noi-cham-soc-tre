<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** tin_nhan.loai_tin_nhan */
enum LoaiTinNhan: string
{
    use EnumHelpers;

    case TEXT = 'TEXT';
    case IMAGE = 'IMAGE';
    case VIDEO = 'VIDEO';
    case FILE = 'FILE';
    case SYSTEM = 'SYSTEM';

    public function label(): string
    {
        return match ($this) {
            self::TEXT => 'Văn bản',
            self::IMAGE => 'Ảnh',
            self::VIDEO => 'Video',
            self::FILE => 'Tệp',
            self::SYSTEM => 'Hệ thống',
        };
    }
}
