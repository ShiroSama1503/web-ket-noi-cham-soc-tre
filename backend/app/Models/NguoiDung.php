<?php

namespace App\Models;

use App\Enums\TrangThaiTaiKhoan;
use App\Enums\VaiTro;
use App\Models\Concerns\LuuThoiGianUtc;
use App\Notifications\DatLaiMatKhau;
use App\Notifications\XacNhanEmail;
use Database\Factories\NguoiDungFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Tài khoản người dùng ứng dụng: phụ huynh hoặc người giữ trẻ (02 §5.2, 03 §2).
 * Cột mật khẩu là `mat_khau` (không phải `password`).
 */
class NguoiDung extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<NguoiDungFactory> */
    use HasApiTokens, HasFactory, LuuThoiGianUtc, Notifiable;

    protected $table = 'nguoi_dung';

    protected $fillable = ['ho_ten', 'email', 'mat_khau', 'so_dien_thoai', 'vai_tro'];

    protected $hidden = ['mat_khau', 'remember_token'];

    protected $attributes = [
        'trang_thai' => 'ACTIVE',
        'so_du_vi' => 0,
    ];

    protected function casts(): array
    {
        return [
            'mat_khau' => 'hashed',
            'email_verified_at' => 'datetime',
            'lan_dang_nhap_cuoi' => 'datetime',
            'vai_tro' => VaiTro::class,
            'trang_thai' => TrangThaiTaiKhoan::class,
            'so_du_vi' => 'integer',
        ];
    }

    // ---- Xác thực -------------------------------------------------------

    public function getAuthPasswordName(): string
    {
        return 'mat_khau';
    }

    public function getAuthPassword(): string
    {
        return $this->mat_khau;
    }

    /** Email luôn lưu chữ thường (CHECK nguoi_dung_email_lower_check). */
    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new XacNhanEmail);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new DatLaiMatKhau($token));
    }

    public function laPhuHuynh(): bool
    {
        return $this->vai_tro === VaiTro::PHU_HUYNH;
    }

    public function laNguoiGiuTre(): bool
    {
        return $this->vai_tro === VaiTro::NGUOI_GIU_TRE;
    }

    public function dangHoatDong(): bool
    {
        return $this->trang_thai === TrangThaiTaiKhoan::ACTIVE;
    }

    // ---- Quan hệ --------------------------------------------------------

    public function phuHuynh(): HasOne
    {
        return $this->hasOne(PhuHuynh::class);
    }

    public function nguoiGiuTre(): HasOne
    {
        return $this->hasOne(NguoiGiuTre::class);
    }

    public function thongBao(): HasMany
    {
        return $this->hasMany(ThongBao::class);
    }

    public function bienDongVi(): HasMany
    {
        return $this->hasMany(BienDongVi::class);
    }

    /** Hồ sơ theo vai trò: PhuHuynh hoặc NguoiGiuTre. */
    public function hoSo(): PhuHuynh|NguoiGiuTre|null
    {
        return $this->laPhuHuynh() ? $this->phuHuynh : $this->nguoiGiuTre;
    }

    /** Ảnh đại diện nằm trên hồ sơ theo vai trò (disk public). */
    public function anhDaiDien(): ?string
    {
        return $this->hoSo()?->anh_dai_dien;
    }
}
