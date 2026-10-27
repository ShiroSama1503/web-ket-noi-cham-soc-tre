<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SkillCategory extends Model
{
    protected $table = 'danh_muc_ky_nang';

    protected $fillable = [
        'ten',
        'ma_slug',
        'nhom_ky_nang',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'dang_hoat_dong' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SkillCategory $category): void {
            if (blank($category->ma_slug)) {
                $category->ma_slug = Str::slug($category->ten);
            }
        });
    }
}
