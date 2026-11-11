<?php

namespace Database\Factories;

use App\Enums\VaiTro;
use App\Models\NguoiDung;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Tài khoản ứng dụng cho test. Mặc định: phụ huynh, đã xác nhận email, ACTIVE, mật khẩu "Demo@123456".
 * Dùng ->phuHuynh() / ->nguoiGiuTre() để tạo kèm hồ sơ theo vai trò.
 *
 * @extends Factory<NguoiDung>
 */
class NguoiDungFactory extends Factory
{
    protected $model = NguoiDung::class;

    protected static ?string $matKhau = null;

    public function definition(): array
    {
        return [
            'ho_ten' => fake('vi_VN')->name(),
            'email' => Str::lower(fake()->unique()->userName()).'@test.local',
            // Đã băm sẵn; cast "hashed" không băm lại giá trị đã là hash.
            'mat_khau' => static::$matKhau ??= Hash::make('Demo@123456'),
            'email_verified_at' => now(),
            'vai_tro' => VaiTro::PHU_HUYNH,
            'trang_thai' => 'ACTIVE',
            'remember_token' => Str::random(10),
        ];
    }

    public function chuaXacNhan(): static
    {
        return $this->state(['email_verified_at' => null]);
    }

    public function biKhoa(string $lyDo = 'Vi phạm điều khoản sử dụng.'): static
    {
        return $this->state(['trang_thai' => 'SUSPENDED', 'ly_do_khoa' => $lyDo]);
    }

    public function phuHuynh(): static
    {
        return $this->state(['vai_tro' => VaiTro::PHU_HUYNH])
            ->afterCreating(fn (NguoiDung $u) => $u->phuHuynh()->create());
    }

    public function nguoiGiuTre(): static
    {
        return $this->state(['vai_tro' => VaiTro::NGUOI_GIU_TRE])
            ->afterCreating(fn (NguoiDung $u) => $u->nguoiGiuTre()->create());
    }
}
