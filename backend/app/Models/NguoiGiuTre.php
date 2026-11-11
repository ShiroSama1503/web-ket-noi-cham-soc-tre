<?php

namespace App\Models;

use App\Enums\TrangThaiKyc;
use App\Enums\TrangThaiNhanViec;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Hồ sơ người giữ trẻ / gia sư (02 §5.6). */
class NguoiGiuTre extends Model
{
    protected $table = 'nguoi_giu_tre';

    protected $fillable = [
        'nguoi_dung_id', 'tinh_thanh_id', 'phuong_xa_id', 'gioi_thieu', 'kinh_nghiem_nam', 'dia_chi_lam_viec',
        'anh_dai_dien', 'ten_ngan_hang', 'chu_tai_khoan', 'so_tai_khoan_ma_hoa',
        'trang_thai_nhan_viec', 'tam_ngung_den', 'ghi_chu_lich',
        'dat_truoc_toi_thieu_gio', 'dat_truoc_toi_da_tuan', 'nghi_giua_ca_phut',
    ];

    protected $hidden = ['so_tai_khoan_ma_hoa'];

    protected $attributes = [
        'kinh_nghiem_nam' => 0,
        'trang_thai_kyc' => 'NOT_SUBMITTED',
        'diem_danh_gia_tb' => 0,
        'so_luot_danh_gia' => 0,
        'trang_thai_nhan_viec' => 'DANG_NHAN',
        'dat_truoc_toi_thieu_gio' => 3,
        'dat_truoc_toi_da_tuan' => 8,
        'nghi_giua_ca_phut' => 30,
    ];

    protected function casts(): array
    {
        return [
            'trang_thai_kyc' => TrangThaiKyc::class,
            'trang_thai_nhan_viec' => TrangThaiNhanViec::class,
            'tam_ngung_den' => 'date',
            'diem_danh_gia_tb' => 'float',
            'so_luot_danh_gia' => 'integer',
            'kinh_nghiem_nam' => 'integer',
            'dat_truoc_toi_thieu_gio' => 'integer',
            'dat_truoc_toi_da_tuan' => 'integer',
            'nghi_giua_ca_phut' => 'integer',
            'so_tai_khoan_ma_hoa' => 'encrypted',
            'thoi_diem_huy_xac_minh' => 'datetime',
        ];
    }

    /** 03 §4.1: chỉ hiện công khai khi tài khoản ACTIVE và KYC VERIFIED. */
    public function scopeCongKhai(Builder $query): void
    {
        $query->where('trang_thai_kyc', TrangThaiKyc::VERIFIED)
            ->whereHas('nguoiDung', fn (Builder $q) => $q->where('trang_thai', 'ACTIVE')->where('vai_tro', 'NGUOI_GIU_TRE'));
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

    public function adminHuyXacMinh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_huy_xac_minh_id');
    }

    public function kyNang(): HasMany
    {
        return $this->hasMany(KyNangNguoiGiuTre::class);
    }

    public function bangCap(): HasMany
    {
        return $this->hasMany(BangCapXacThuc::class);
    }

    public function bangGia(): HasMany
    {
        return $this->hasMany(BangGiaDichVu::class);
    }

    public function lichLamViec(): HasMany
    {
        return $this->hasMany(LichLamViec::class);
    }

    public function lichNghi(): HasMany
    {
        return $this->hasMany(LichNghiDotXuat::class);
    }

    public function donDatLich(): HasMany
    {
        return $this->hasMany(DonDatLich::class);
    }

    public function lichDinhKy(): HasMany
    {
        return $this->hasMany(LichDinhKy::class);
    }
}
