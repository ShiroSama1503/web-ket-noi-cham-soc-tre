<?php

namespace App\Models;

use App\Enums\TrangThaiLichDinhKy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Chuỗi đặt lịch lặp lại hàng tuần (02 §5.23, 03 §8.3). */
class LichDinhKy extends Model
{
    protected $table = 'lich_dinh_ky';

    /** Các cột này chỉ do RecurringBookingService ghi, không nhận trực tiếp từ request. */
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $attributes = ['trang_thai' => 'CHO_XAC_NHAN'];

    protected function casts(): array
    {
        return [
            'trang_thai' => TrangThaiLichDinhKy::class,
            'ngay_bat_dau' => 'date',
            'thu_trong_tuan' => 'integer',
            'so_tuan' => 'integer',
            'tong_so_buoi' => 'integer',
        ];
    }

    public function phuHuynh(): BelongsTo
    {
        return $this->belongsTo(PhuHuynh::class);
    }

    public function nguoiGiuTre(): BelongsTo
    {
        return $this->belongsTo(NguoiGiuTre::class);
    }

    public function treNho(): BelongsTo
    {
        return $this->belongsTo(TreNho::class)->withTrashed();
    }

    public function bangGiaDichVu(): BelongsTo
    {
        return $this->belongsTo(BangGiaDichVu::class);
    }

    public function buoi(): HasMany
    {
        return $this->hasMany(DonDatLich::class)->orderBy('so_thu_tu_buoi');
    }

    /** Đánh giá của cả chuỗi (1 lần / hợp đồng). */
    public function danhGia(): HasOne
    {
        return $this->hasOne(DanhGiaPhanHoi::class);
    }

    public function giaoDich(): HasMany
    {
        return $this->hasMany(GiaoDichThanhToan::class);
    }
}
