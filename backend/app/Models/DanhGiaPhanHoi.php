<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Đánh giá của phụ huynh cho người giữ trẻ theo hợp đồng: 1 đơn lẻ hoặc 1 chuỗi định kỳ (02 §5.21, thay đổi #20). */
class DanhGiaPhanHoi extends Model
{
    protected $table = 'danh_gia_phan_hoi';

    protected $fillable = ['diem_tong', 'diem_an_toan', 'diem_chuyen_mon', 'diem_thai_do', 'nhan_xet'];

    protected $attributes = ['bi_an' => false];

    protected function casts(): array
    {
        return [
            'diem_tong' => 'integer',
            'diem_an_toan' => 'integer',
            'diem_chuyen_mon' => 'integer',
            'diem_thai_do' => 'integer',
            'bi_an' => 'boolean',
        ];
    }

    public function donDatLich(): BelongsTo
    {
        return $this->belongsTo(DonDatLich::class);
    }

    public function lichDinhKy(): BelongsTo
    {
        return $this->belongsTo(LichDinhKy::class);
    }

    public function nguoiDanhGia(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_danh_gia_id');
    }

    public function nguoiDuocDanhGia(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_duoc_danh_gia_id');
    }
}
