<?php

namespace App\Models;

use App\Enums\LoaiNhatKy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Nhật ký ca làm (02 §5.16, 03 §10). */
class NhatKyCaLam extends Model
{
    protected $table = 'nhat_ky_ca_lam';

    protected $fillable = ['loai_nhat_ky', 'noi_dung', 'thoi_diem'];

    protected $attributes = ['loai_nhat_ky' => 'CAP_NHAT'];

    protected function casts(): array
    {
        return [
            'loai_nhat_ky' => LoaiNhatKy::class,
            'thoi_diem' => 'datetime',
        ];
    }

    public function donDatLich(): BelongsTo
    {
        return $this->belongsTo(DonDatLich::class);
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class);
    }

    public function tep(): HasMany
    {
        return $this->hasMany(NhatKyTep::class);
    }
}
