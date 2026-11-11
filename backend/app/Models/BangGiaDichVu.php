<?php

namespace App\Models;

use App\Enums\DonViTinh;
use App\Enums\LoaiDichVu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Gói dịch vụ / bảng giá. Ngừng cung cấp = dang_hoat_dong false, không xóa (02 §5.11, 03 §6). */
class BangGiaDichVu extends Model
{
    protected $table = 'bang_gia_dich_vu';

    protected $fillable = [
        'danh_muc_ky_nang_id', 'ten_goi_dich_vu', 'loai_dich_vu', 'mo_ta', 'don_vi_tinh', 'don_gia', 'dang_hoat_dong',
    ];

    protected $attributes = ['dang_hoat_dong' => true];

    protected function casts(): array
    {
        return [
            'loai_dich_vu' => LoaiDichVu::class,
            'don_vi_tinh' => DonViTinh::class,
            'don_gia' => 'integer',
            'dang_hoat_dong' => 'boolean',
        ];
    }

    public function nguoiGiuTre(): BelongsTo
    {
        return $this->belongsTo(NguoiGiuTre::class);
    }

    public function danhMucKyNang(): BelongsTo
    {
        return $this->belongsTo(DanhMucKyNang::class);
    }

    public function scopeDangHoatDong(Builder $query): void
    {
        $query->where('dang_hoat_dong', true);
    }
}
