<?php

namespace App\Enums\Concerns;

trait EnumHelpers
{
    /** @return list<string> Danh sách mã, dùng cho rule `in:` và CHECK. */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> mã => nhãn, dùng cho Select của Filament. */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
