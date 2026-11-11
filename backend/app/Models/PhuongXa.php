<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Phường/xã (02 §5.4). */
class PhuongXa extends Model
{
    protected $table = 'phuong_xa';

    protected $fillable = ['tinh_thanh_id', 'ma_dinh_danh', 'ten', 'dang_hoat_dong'];

    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean'];
    }

    public function tinhThanh(): BelongsTo
    {
        return $this->belongsTo(TinhThanh::class);
    }

    public function scopeDangHoatDong(Builder $query): void
    {
        $query->where('dang_hoat_dong', true);
    }
}
