<?php

namespace App\Models;

use App\Enums\GioiTinh;
use App\Enums\NhomMau;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Hồ sơ trẻ — dữ liệu nhạy cảm, soft delete (02 §5.7, 03 §3.4–3.5). */
class TreNho extends Model
{
    use SoftDeletes;

    protected $table = 'tre_nho';

    protected $fillable = [
        'ho_ten', 'ngay_sinh', 'gioi_tinh', 'nhom_mau', 'di_ung', 'tinh_cach', 'so_thich', 'luu_y_dac_biet',
    ];

    protected $attributes = ['gioi_tinh' => 'CHUA_RO'];

    protected function casts(): array
    {
        return [
            'ngay_sinh' => 'date',
            'gioi_tinh' => GioiTinh::class,
            'nhom_mau' => NhomMau::class,
        ];
    }

    public function phuHuynh(): BelongsTo
    {
        return $this->belongsTo(PhuHuynh::class);
    }

    public function donDatLich(): HasMany
    {
        return $this->hasMany(DonDatLich::class);
    }
}
