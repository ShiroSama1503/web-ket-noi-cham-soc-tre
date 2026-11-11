<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Thông báo trong ứng dụng (02 §5.22). du_lieu không chứa secret/URL. */
class ThongBao extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'thong_bao';

    protected $fillable = ['nguoi_dung_id', 'loai_thong_bao', 'tieu_de', 'noi_dung', 'don_dat_lich_id', 'du_lieu'];

    protected function casts(): array
    {
        return [
            'du_lieu' => 'array',
            'da_doc_luc' => 'datetime',
        ];
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class);
    }

    public function donDatLich(): BelongsTo
    {
        return $this->belongsTo(DonDatLich::class);
    }

    public function scopeChuaDoc(Builder $query): void
    {
        $query->whereNull('da_doc_luc');
    }
}
