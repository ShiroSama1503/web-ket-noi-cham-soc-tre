<?php

namespace App\Models;

use App\Enums\NhomKyNang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Danh mục kỹ năng do admin quản lý (02 §5.8). */
class DanhMucKyNang extends Model
{
    protected $table = 'danh_muc_ky_nang';

    protected $fillable = ['ten', 'ma_slug', 'nhom_ky_nang', 'mo_ta', 'bieu_tuong', 'dang_hoat_dong'];

    protected $attributes = ['dang_hoat_dong' => true];

    protected function casts(): array
    {
        return [
            'nhom_ky_nang' => NhomKyNang::class,
            'dang_hoat_dong' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Tự sinh slug từ tên nếu bỏ trống (02 §5.8).
        static::saving(function (self $danhMuc) {
            if (blank($danhMuc->ma_slug)) {
                $danhMuc->ma_slug = Str::slug($danhMuc->ten);
            }
        });
    }

    public function kyNangNguoiGiuTre(): HasMany
    {
        return $this->hasMany(KyNangNguoiGiuTre::class);
    }

    public function scopeDangHoatDong(Builder $query): void
    {
        $query->where('dang_hoat_dong', true);
    }
}
