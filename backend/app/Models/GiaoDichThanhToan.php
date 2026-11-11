<?php

namespace App\Models;

use App\Enums\LoaiGiaoDich;
use App\Enums\NhaCungCap;
use App\Enums\TrangThaiGiaoDich;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sổ giao dịch (02 §5.18, 09 §9). Chỉ PaymentService/EscrowService/WalletService ghi. */
class GiaoDichThanhToan extends Model
{
    protected $table = 'giao_dich_thanh_toan';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $hidden = ['du_lieu_webhook'];

    protected $attributes = [
        'nha_cung_cap' => 'QR_WEBHOOK',
        'don_vi_tien' => 'VND',
        'trang_thai' => 'PENDING',
    ];

    protected function casts(): array
    {
        return [
            'loai_giao_dich' => LoaiGiaoDich::class,
            'nha_cung_cap' => NhaCungCap::class,
            'trang_thai' => TrangThaiGiaoDich::class,
            'so_tien' => 'integer',
            'dot_thanh_toan' => 'integer',
            'du_lieu_webhook' => 'array',
            'thoi_diem_thanh_toan' => 'datetime',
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

    public function nguoiThanhToan(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_thanh_toan_id');
    }

    public function nguoiNhan(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_nhan_id');
    }
}
