<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ngày nghỉ / nghỉ theo giờ (02 §5.13, 03 §7.5). */
class LichNghiDotXuat extends Model
{
    protected $table = 'lich_nghi_dot_xuat';

    protected $fillable = ['thoi_gian_bat_dau', 'thoi_gian_ket_thuc', 'ly_do', 'ca_ngay'];

    protected $attributes = ['ca_ngay' => false];

    protected function casts(): array
    {
        return [
            'thoi_gian_bat_dau' => 'datetime',
            'thoi_gian_ket_thuc' => 'datetime',
            'ca_ngay' => 'boolean',
        ];
    }

    public function nguoiGiuTre(): BelongsTo
    {
        return $this->belongsTo(NguoiGiuTre::class);
    }
}
