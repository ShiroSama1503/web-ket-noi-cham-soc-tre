<?php

namespace App\Models;

use App\Enums\LoaiTep;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ảnh/tệp đính kèm nhật ký, disk private (02 §5.17). */
class NhatKyTep extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'nhat_ky_tep';

    protected $fillable = ['ten_tep_goc', 'duong_dan_storage', 'loai_tep', 'mime_type', 'dung_luong_byte'];

    protected $hidden = ['duong_dan_storage'];

    protected function casts(): array
    {
        return [
            'loai_tep' => LoaiTep::class,
            'dung_luong_byte' => 'integer',
        ];
    }

    public function nhatKy(): BelongsTo
    {
        return $this->belongsTo(NhatKyCaLam::class, 'nhat_ky_ca_lam_id');
    }
}
