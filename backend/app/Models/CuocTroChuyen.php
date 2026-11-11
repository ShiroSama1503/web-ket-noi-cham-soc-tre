<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Hội thoại 1-1 phụ huynh × người giữ trẻ (02 §5.19). */
class CuocTroChuyen extends Model
{
    protected $table = 'cuoc_tro_chuyen';

    protected $fillable = ['phu_huynh_id', 'nguoi_giu_tre_id', 'don_dat_lich_id'];

    public function phuHuynh(): BelongsTo
    {
        return $this->belongsTo(PhuHuynh::class);
    }

    public function nguoiGiuTre(): BelongsTo
    {
        return $this->belongsTo(NguoiGiuTre::class);
    }

    public function donDatLich(): BelongsTo
    {
        return $this->belongsTo(DonDatLich::class);
    }

    public function tinNhan(): HasMany
    {
        return $this->hasMany(TinNhan::class);
    }
}
