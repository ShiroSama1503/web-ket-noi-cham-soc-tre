<?php

namespace App\Models;

use App\Enums\MucDoKyNang;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kỹ năng của từng người giữ trẻ (02 §5.9, 03 §3.3). */
class KyNangNguoiGiuTre extends Model
{
    protected $table = 'ky_nang_nguoi_giu_tre';

    protected $fillable = ['danh_muc_ky_nang_id', 'muc_do', 'kinh_nghiem_nam', 'mo_ta_kinh_nghiem'];

    protected $attributes = ['kinh_nghiem_nam' => 0];

    protected function casts(): array
    {
        return [
            'muc_do' => MucDoKyNang::class,
            'kinh_nghiem_nam' => 'integer',
        ];
    }

    public function nguoiGiuTre(): BelongsTo
    {
        return $this->belongsTo(NguoiGiuTre::class);
    }

    public function danhMuc(): BelongsTo
    {
        return $this->belongsTo(DanhMucKyNang::class, 'danh_muc_ky_nang_id');
    }

    public function bangCap(): HasMany
    {
        return $this->hasMany(BangCapXacThuc::class);
    }
}
