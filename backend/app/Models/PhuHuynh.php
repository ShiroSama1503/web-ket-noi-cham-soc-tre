<?php

namespace App\Models;

use App\Enums\NoiNhanHoanTien;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Hồ sơ phụ huynh (02 §5.5). */
class PhuHuynh extends Model
{
    protected $table = 'phu_huynh';

    protected $fillable = [
        'nguoi_dung_id', 'tinh_thanh_id', 'phuong_xa_id', 'dia_chi_chi_tiet', 'anh_dai_dien',
        'noi_nhan_hoan_tien', 'ten_ngan_hang', 'chu_tai_khoan', 'so_tai_khoan_ma_hoa',
    ];

    protected $hidden = ['so_tai_khoan_ma_hoa'];

    protected $attributes = ['noi_nhan_hoan_tien' => 'VI'];

    protected function casts(): array
    {
        return [
            'noi_nhan_hoan_tien' => NoiNhanHoanTien::class,
            'so_tai_khoan_ma_hoa' => 'encrypted',
        ];
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class);
    }

    public function tinhThanh(): BelongsTo
    {
        return $this->belongsTo(TinhThanh::class);
    }

    public function phuongXa(): BelongsTo
    {
        return $this->belongsTo(PhuongXa::class);
    }

    public function treNho(): HasMany
    {
        return $this->hasMany(TreNho::class);
    }

    public function donDatLich(): HasMany
    {
        return $this->hasMany(DonDatLich::class);
    }

    public function lichDinhKy(): HasMany
    {
        return $this->hasMany(LichDinhKy::class);
    }

    public function cuocTroChuyen(): HasMany
    {
        return $this->hasMany(CuocTroChuyen::class);
    }
}
