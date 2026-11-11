<?php

namespace App\Models;

use App\Enums\KetQuaKhieuNai;
use App\Enums\LoaiKhieuNai;
use App\Enums\TrangThaiKhieuNai;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Khiếu nại / tranh chấp (02 §5.25, 09 §8). */
class KhieuNai extends Model
{
    protected $table = 'khieu_nai';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $attributes = ['trang_thai' => 'MO'];

    protected function casts(): array
    {
        return [
            'loai' => LoaiKhieuNai::class,
            'trang_thai' => TrangThaiKhieuNai::class,
            'ket_qua' => KetQuaKhieuNai::class,
            'minh_chung' => 'array',
            'so_tien_hoan' => 'integer',
            'thoi_diem_giai_quyet' => 'datetime',
        ];
    }

    public function donDatLich(): BelongsTo
    {
        return $this->belongsTo(DonDatLich::class);
    }

    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_tao_id');
    }

    public function adminXuLy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_xu_ly_id');
    }
}
