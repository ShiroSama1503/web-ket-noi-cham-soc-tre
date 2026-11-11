<?php

namespace Tests\Feature\Auth;

use App\Models\NguoiDung;
use App\Notifications\DatLaiMatKhau;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** 08 §2.1 — quên / đặt lại / đổi mật khẩu (03 §2.5). */
class MatKhauTest extends TestCase
{
    use RefreshDatabase;

    public function test_quen_mat_khau_luon_cung_thong_bao_va_link_ve_frontend(): void
    {
        Notification::fake();
        $nguoiDung = NguoiDung::factory()->create(['email' => 'an@demo.local']);

        $a = $this->postJson('/api/auth/forgot-password', ['email' => 'AN@demo.local'])->assertOk()->json('message');
        $b = $this->postJson('/api/auth/forgot-password', ['email' => 'khongco@demo.local'])->assertOk()->json('message');

        $this->assertSame('Nếu email tồn tại, hệ thống đã gửi hướng dẫn đặt lại mật khẩu.', $a);
        $this->assertSame($a, $b);

        Notification::assertSentTo($nguoiDung, DatLaiMatKhau::class, function (DatLaiMatKhau $n) use ($nguoiDung) {
            return str_starts_with($n->resetUrl($nguoiDung), config('app.frontend_url').'/auth/reset-password?token=');
        });
    }

    public function test_dat_lai_mat_khau_thu_hoi_moi_token_cu(): void
    {
        $nguoiDung = NguoiDung::factory()->create(['email' => 'an@demo.local']);
        $nguoiDung->createToken('web');
        $nguoiDung->createToken('web');
        $token = Password::broker('nguoi_dung')->createToken($nguoiDung);

        $this->postJson('/api/auth/reset-password', [
            'token' => $token, 'email' => 'an@demo.local',
            'mat_khau' => 'MoiMoi12345', 'mat_khau_confirmation' => 'MoiMoi12345',
        ])->assertOk();

        $this->assertTrue(Hash::check('MoiMoi12345', $nguoiDung->fresh()->mat_khau));
        $this->assertSame(0, $nguoiDung->tokens()->count());
    }

    public function test_dat_lai_mat_khau_token_sai_422(): void
    {
        NguoiDung::factory()->create(['email' => 'an@demo.local']);

        $this->postJson('/api/auth/reset-password', [
            'token' => 'sai', 'email' => 'an@demo.local',
            'mat_khau' => 'MoiMoi12345', 'mat_khau_confirmation' => 'MoiMoi12345',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
    }

    public function test_doi_mat_khau_giu_phien_hien_tai_thu_hoi_phien_khac(): void
    {
        $nguoiDung = NguoiDung::factory()->create();
        $phienKhac = $nguoiDung->createToken('web')->plainTextToken;
        $phienNay = $nguoiDung->createToken('web')->plainTextToken;

        $this->withToken($phienNay)->patchJson('/api/auth/password', [
            'mat_khau_hien_tai' => 'Demo@123456',
            'mat_khau' => 'MoiMoi12345', 'mat_khau_confirmation' => 'MoiMoi12345',
        ])->assertOk();

        $this->assertTrue(Hash::check('MoiMoi12345', $nguoiDung->fresh()->mat_khau));

        $this->app['auth']->forgetGuards();
        $this->withToken($phienNay)->getJson('/api/auth/me')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($phienKhac)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_doi_mat_khau_sai_mat_khau_hien_tai_422(): void
    {
        $nguoiDung = NguoiDung::factory()->create();

        $this->withToken($nguoiDung->createToken('web')->plainTextToken)->patchJson('/api/auth/password', [
            'mat_khau_hien_tai' => 'Sai123456',
            'mat_khau' => 'MoiMoi12345', 'mat_khau_confirmation' => 'MoiMoi12345',
        ])->assertUnprocessable()->assertJsonPath('errors.mat_khau_hien_tai.0', 'Mật khẩu hiện tại không đúng.');
    }
}
