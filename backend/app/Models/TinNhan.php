<?php

namespace App\Models;

use App\Enums\LoaiTinNhan;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tin nhắn (02 §5.20). */
class TinNhan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'tin_nhan';

    protected $fillable = ['loai_tin_nhan', 'noi_dung', 'duong_dan_storage'];

    protected $hidden = ['duong_dan_storage'];

    protected $attributes = ['loai_tin_nhan' => 'TEXT'];

    protected function casts(): array
    {
        return [
            'loai_tin_nhan' => LoaiTinNhan::class,
            'da_doc_luc' => 'datetime',
        ];
    }

    public function cuocTroChuyen(): BelongsTo
    {
        return $this->belongsTo(CuocTroChuyen::class);
    }

    public function nguoiGui(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }
}
