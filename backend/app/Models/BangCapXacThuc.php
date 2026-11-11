<?php

namespace App\Models;

use App\Enums\LoaiGiayTo;
use App\Enums\TrangThaiDuyet;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Giấy tờ KYC & chứng chỉ; file nằm trên disk private (02 §5.10, 03 §5). */
class BangCapXacThuc extends Model
{
    protected $table = 'bang_cap_xac_thuc';

    protected $fillable = ['ky_nang_nguoi_giu_tre_id', 'loai_giay_to', 'ten_giay_to', 'duong_dan_storage'];

    protected $hidden = ['duong_dan_storage'];

    protected $attributes = ['trang_thai_duyet' => 'PENDING'];

    protected function casts(): array
    {
        return [
            'loai_giay_to' => LoaiGiayTo::class,
            'trang_thai_duyet' => TrangThaiDuyet::class,
            'thoi_diem_duyet' => 'datetime',
        ];
    }

    public function nguoiGiuTre(): BelongsTo
    {
        return $this->belongsTo(NguoiGiuTre::class);
    }

    public function kyNang(): BelongsTo
    {
        return $this->belongsTo(KyNangNguoiGiuTre::class, 'ky_nang_nguoi_giu_tre_id');
    }

    public function adminDuyet(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_duyet_id');
    }
}
