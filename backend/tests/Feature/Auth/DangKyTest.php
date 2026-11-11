<?php

namespace Tests\Feature\Auth;

use App\Models\NguoiDung;
use App\Notifications\XacNhanEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** 08 §2.1 — đăng ký & xác nhận email (03 §2.2). */
class DangKyTest extends TestCase
{
    use RefreshDatabase;

    private function duLieu(array $ghiDe = []): array
    {
        return [
            'ho_ten' => 'Nguyễn Thị An',
            'email' => 'An@Demo.Local',
            'mat_khau' => 'MatKhau123',
            'mat_khau_confirmation' => 'MatKhau123',
            'vai_tro' => 'PHU_HUYNH',
            ...$ghiDe,
        ];
    }

    public function test_dang_ky_phu_huynh_tao_ho_so_va_gui_email_xac_nhan(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->duLieu(['so_dien_thoai' => '0912 345.678']))
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'an@demo.local')
            ->assertJsonPath('data.user.vai_tro', 'PHU_HUYNH')
            ->assertJsonPath('data.user.so_dien_thoai', '0912345678')
            ->assertJsonPath('data.user.email_verified_at', null)
            ->assertJsonMissingPath('data.token')
            ->assertJsonMissingPath('warning');

        $nguoiDung = NguoiDung::where('email', 'an@demo.local')->firstOrFail();
        $this->assertNotNull($nguoiDung->phuHuynh);
        $this->assertNull($nguoiDung->nguoiGiuTre);
        $this->assertNotSame('MatKhau123', $nguoiDung->mat_khau);
        Notification::assertSentTo($nguoiDung, XacNhanEmail::class);
    }

    public function test_dang_ky_nguoi_giu_tre_tao_ho_so_kyc_chua_nop(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->duLieu(['email' => 'gt@demo.local', 'vai_tro' => 'NGUOI_GIU_TRE']))->assertCreated();

        $hoSo = NguoiDung::where('email', 'gt@demo.local')->firstOrFail()->nguoiGiuTre;
        $this->assertSame('NOT_SUBMITTED', $hoSo->trang_thai_kyc->value);
    }

    public function test_email_trung_khong_phan_biet_hoa_thuong_bi_422(): void
    {
        NguoiDung::factory()->create(['email' => 'an@demo.local']);

        $this->postJson('/api/auth/register', $this->duLieu())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_validation_mat_khau_va_vai_tro(): void
    {
        $this->postJson('/api/auth/register', $this->duLieu([
            'mat_khau' => 'abcdefgh', 'mat_khau_confirmation' => 'abcdefgh', 'vai_tro' => 'ADMIN',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mat_khau', 'vai_tro'])
            ->assertJsonPath('errors.mat_khau.0', 'Mật khẩu phải có ít nhất một chữ số.');
    }

    public function test_so_dien_thoai_sai_van_tao_tai_khoan_kem_canh_bao(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->duLieu(['so_dien_thoai' => '12ab']))
            ->assertCreated()
            ->assertJsonPath('data.user.so_dien_thoai', null)
            ->assertJsonPath('warning', 'Số điện thoại không hợp lệ nên chưa được lưu. Vui lòng cập nhật trong trang Hồ sơ.');
    }

    public function test_so_dien_thoai_trung_van_tao_tai_khoan_kem_canh_bao(): void
    {
        Notification::fake();
        NguoiDung::factory()->create(['so_dien_thoai' => '0912345678']);

        $this->postJson('/api/auth/register', $this->duLieu(['so_dien_thoai' => '0912.345.678']))
            ->assertCreated()
            ->assertJsonPath('data.user.so_dien_thoai', null)
            ->assertJsonPath('warning', fn ($w) => str_starts_with($w, 'Số điện thoại đã được tài khoản khác sử dụng'));
    }

    public function test_link_xac_nhan_email_hop_le_chuyen_ve_trang_dang_nhap(): void
    {
        $nguoiDung = NguoiDung::factory()->chuaXacNhan()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $nguoiDung->id, 'hash' => sha1($nguoiDung->email),
        ]);

        $this->get($url)->assertRedirect(config('app.frontend_url').'/auth/login?verified=1');
        $this->assertTrue($nguoiDung->fresh()->hasVerifiedEmail());
    }

    public function test_link_xac_nhan_het_han_hoac_sai_hash_khong_xac_nhan(): void
    {
        $nguoiDung = NguoiDung::factory()->chuaXacNhan()->create();

        $hetHan = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $nguoiDung->id, 'hash' => sha1($nguoiDung->email)]);
        $saiHash = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $nguoiDung->id, 'hash' => sha1('khac@x.y')]);

        $this->get($hetHan)->assertRedirect(config('app.frontend_url').'/auth/login?verified=0');
        $this->get($saiHash)->assertRedirect(config('app.frontend_url').'/auth/login?verified=0');
        $this->assertFalse($nguoiDung->fresh()->hasVerifiedEmail());
    }

    public function test_gui_lai_email_xac_nhan_luon_cung_thong_bao(): void
    {
        Notification::fake();
        $chuaXacNhan = NguoiDung::factory()->chuaXacNhan()->create();

        $a = $this->postJson('/api/auth/email/resend', ['email' => $chuaXacNhan->email])->assertOk()->json('message');
        $b = $this->postJson('/api/auth/email/resend', ['email' => 'khong-ton-tai@x.y'])->assertOk()->json('message');

        $this->assertSame($a, $b);
        Notification::assertSentTo($chuaXacNhan, XacNhanEmail::class);
    }
}
