<?php

namespace App\Models;

use App\Enums\BenHuy;
use App\Enums\DonViTinh;
use App\Enums\LoaiDichVu;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiTamGiu;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Đơn đặt lịch — bảng trung tâm (02 §5.14, 03 §8, 09).
 * Không mass-assign từ request: mọi cột do BookingService / BookingStatusService tính và ghi.
 */
class DonDatLich extends Model
{
    protected $table = 'don_dat_lich';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $attributes = [
        'trang_thai' => 'PENDING',
        'ty_le_coc' => 30,
        'phuong_thuc_thanh_toan' => 'COC',
        'trang_thai_tam_giu' => 'CHUA_THANH_TOAN',
        'so_tien_da_tra' => 0,
        'phu_huynh_xac_nhan_hoan_tat' => false,
    ];

    protected function casts(): array
    {
        return [
            'trang_thai' => TrangThaiDon::class,
            'loai_dich_vu_snapshot' => LoaiDichVu::class,
            'don_vi_tinh_snapshot' => DonViTinh::class,
            'phuong_thuc_thanh_toan' => PhuongThucThanhToan::class,
            'trang_thai_tam_giu' => TrangThaiTamGiu::class,
            'ben_huy' => BenHuy::class,
            'thoi_gian_bat_dau' => 'datetime',
            'thoi_gian_ket_thuc' => 'datetime',
            'han_phan_hoi' => 'datetime',
            'thoi_diem_chap_nhan' => 'datetime',
            'han_thanh_toan_coc' => 'datetime',
            'han_thanh_toan_con_lai' => 'datetime',
            'thoi_diem_giai_ngan' => 'datetime',
            'thoi_diem_bat_dau_thuc_te' => 'datetime',
            'thoi_diem_ket_thuc_thuc_te' => 'datetime',
            'thoi_diem_xac_nhan_hoan_tat' => 'datetime',
            'phu_huynh_xac_nhan_hoan_tat' => 'boolean',
            'don_gia_snapshot' => 'integer',
            'so_luong_tinh_tien' => 'float',
            'tong_tien' => 'integer',
            'ty_le_coc' => 'float',
            'tien_coc' => 'integer',
            'so_tien_da_tra' => 'integer',
            'ty_le_phi_nen_tang' => 'float',
            'gio_mien_phi_huy_snapshot' => 'integer',
            'gio_huy_muon_snapshot' => 'integer',
            'ty_le_phi_huy_muon_snapshot' => 'float',
            'ty_le_phi_huy_sat_gio_snapshot' => 'float',
            'gio_khieu_nai_snapshot' => 'integer',
            'phi_nen_tang' => 'integer',
            'tien_nguoi_giu_tre_nhan' => 'integer',
            'phi_huy' => 'integer',
            'so_tien_hoan' => 'integer',
            'so_thu_tu_buoi' => 'integer',
            'dot_thanh_toan' => 'integer',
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

    /** Đơn cũ vẫn hiển thị trẻ đã xóa mềm (03 §3.4). */
    public function treNho(): BelongsTo
    {
        return $this->belongsTo(TreNho::class)->withTrashed();
    }

    public function bangGiaDichVu(): BelongsTo
    {
        return $this->belongsTo(BangGiaDichVu::class);
    }

    public function lichDinhKy(): BelongsTo
    {
        return $this->belongsTo(LichDinhKy::class);
    }

    public function lichSuTrangThai(): HasMany
    {
        return $this->hasMany(LichSuTrangThaiDon::class)->orderBy('created_at');
    }

    public function nhatKy(): HasMany
    {
        return $this->hasMany(NhatKyCaLam::class);
    }

    public function giaoDich(): HasMany
    {
        return $this->hasMany(GiaoDichThanhToan::class);
    }

    public function danhGia(): HasMany
    {
        return $this->hasMany(DanhGiaPhanHoi::class);
    }

    public function khieuNai(): HasMany
    {
        return $this->hasMany(KhieuNai::class);
    }
}
