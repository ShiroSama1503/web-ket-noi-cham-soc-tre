<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một khung giờ có thể làm việc của một thứ (02 §5.12, 03 §7.1).
 * thu_trong_tuan: 1 = Thứ Hai … 7 = Chủ Nhật. gio_ket_thuc có thể là "24:00:00".
 */
class LichLamViec extends Model
{
    protected $table = 'lich_lam_viec';

    protected $fillable = ['thu_trong_tuan', 'gio_bat_dau', 'gio_ket_thuc'];

    protected function casts(): array
    {
        return ['thu_trong_tuan' => 'integer'];
    }

    public function nguoiGiuTre(): BelongsTo
    {
        return $this->belongsTo(NguoiGiuTre::class);
    }
}
