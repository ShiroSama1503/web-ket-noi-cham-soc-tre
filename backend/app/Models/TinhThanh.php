<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tỉnh/thành (02 §5.3). */
class TinhThanh extends Model
{
    protected $table = 'tinh_thanh';

    protected $fillable = ['ma_dinh_danh', 'ten', 'dang_hoat_dong'];

    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean'];
    }

    public function phuongXa(): HasMany
    {
        return $this->hasMany(PhuongXa::class);
    }

    public function scopeDangHoatDong(Builder $query): void
    {
        $query->where('dang_hoat_dong', true);
    }
}
