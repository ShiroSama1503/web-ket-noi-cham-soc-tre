<?php

namespace Tests\Feature\Auth;

use App\Models\NguoiDung;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** 08 §2.1 — đăng nhập, token, phân quyền (03 §2.4, §2.6). */
class DangNhapTest extends TestCase
{
    use RefreshDatabase;

    private function dangNhap(string $email, string $matKhau = 'Demo@123456')
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'mat_khau' => $matKhau]);
    }

    /** Guard cache user giữa các request trong cùng 1 test — xóa để mô phỏng request mới. */
    private function requestMoi(): void
    {
        $this->app['auth']->forgetGuards();
    }

    public function test_dang_nhap_dung_tra_token_va_user(): void
    {
        $nguoiDung = NguoiDung::factory()->phuHuynh()->create(['email' => 'an@demo.local']);

        $this->dangNhap('AN@demo.local')
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'user' => ['id', 'ho_ten', 'email', 'so_dien_thoai', 'vai_tro', 'trang_thai', 'email_verified_at', 'anh_dai_dien_url', 'so_thong_bao_chua_doc']]])
            ->assertJsonPath('data.user.id', $nguoiDung->id)
            ->assertJsonPath('data.expires_at', fn ($v) => str_ends_with($v, '+07:00'));

        $this->assertNotNull($nguoiDung->fresh()->lan_dang_nhap_cuoi);
        $this->assertSame('web', $nguoiDung->tokens()->first()->name);
    }

    public function test_sai_mat_khau_hoac_email_khong_ton_tai_cung_thong_bao_401(): void
    {
        NguoiDung::factory()->create(['email' => 'an@demo.local']);

        $this->dangNhap('an@demo.local', 'Sai123456')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_CREDENTIALS')
            ->assertJsonPath('message', 'Email hoặc mật khẩu không đúng.');

        $this->dangNhap('khongco@demo.local')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_CREDENTIALS');
    }

    public function test_chua_xac_nhan_email_403(): void
    {
        NguoiDung::factory()->chuaXacNhan()->create(['email' => 'an@demo.local']);

        $this->dangNhap('an@demo.local')->assertForbidden()->assertJsonPath('code', 'EMAIL_NOT_VERIFIED');
    }

    public function test_tai_khoan_bi_khoa_403_kem_ly_do(): void
    {
        NguoiDung::factory()->biKhoa('Spam tin nhắn.')->create(['email' => 'an@demo.local']);

        $this->dangNhap('an@demo.local')
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_INACTIVE')
            ->assertJsonPath('ly_do_khoa', 'Spam tin nhắn.');
    }

    public function test_sai_5_lan_thi_lan_thu_6_bi_429_ke_ca_dung_mat_khau(): void
    {
        NguoiDung::factory()->create(['email' => 'an@demo.local']);

        for ($i = 0; $i < 5; $i++) {
            $this->dangNhap('an@demo.local', 'Sai123456')->assertUnauthorized();
        }

        $this->dangNhap('an@demo.local')->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_ATTEMPTS');
    }

    public function test_doi_ip_qua_x_forwarded_for_khong_lach_duoc_gioi_han_theo_email(): void
    {
        NguoiDung::factory()->create(['email' => 'an@demo.local']);

        // Mỗi lần giả một IP khác: bộ đếm theo email|ip luôn mới, nhưng bộ đếm theo email vẫn tăng.
        for ($i = 1; $i <= AuthService::SO_LAN_SAI_THEO_EMAIL; $i++) {
            $this->withHeader('X-Forwarded-For', "10.0.0.{$i}")
                ->dangNhap('an@demo.local', 'Sai123456')->assertUnauthorized();
        }

        $this->withHeader('X-Forwarded-For', '10.0.1.1')
            ->dangNhap('an@demo.local')->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_ATTEMPTS');
    }

    public function test_email_khong_ton_tai_van_bi_dem_lan_sai(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->dangNhap('khongco@demo.local', 'Sai123456')->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
        }

        $this->dangNhap('khongco@demo.local', 'Sai123456')->assertStatus(429);
    }

    public function test_dang_nhap_dung_xoa_bo_dem_lan_sai(): void
    {
        NguoiDung::factory()->create(['email' => 'an@demo.local']);

        for ($i = 0; $i < 4; $i++) {
            $this->dangNhap('an@demo.local', 'Sai123456');
        }
        $this->dangNhap('an@demo.local')->assertOk();

        for ($i = 0; $i < 4; $i++) {
            $this->dangNhap('an@demo.local', 'Sai123456')->assertUnauthorized();
        }
    }

    public function test_me_va_logout_thu_hoi_token(): void
    {
        NguoiDung::factory()->create(['email' => 'an@demo.local']);
        $token = $this->dangNhap('an@demo.local')->json('data.token');

        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.user.email', 'an@demo.local');
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->requestMoi();
        $this->withToken($token)->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
    }

    public function test_thieu_sai_hoac_het_han_token_401(): void
    {
        $nguoiDung = NguoiDung::factory()->create();

        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->withToken('1|khong-hop-le')->getJson('/api/auth/me')->assertUnauthorized();

        $hetHan = $nguoiDung->createToken('web', ['*'], now()->subMinute())->plainTextToken;
        $this->requestMoi();
        $this->withToken($hetHan)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_bi_khoa_sau_khi_dang_nhap_thi_bi_chan_403(): void
    {
        $nguoiDung = NguoiDung::factory()->create();
        $token = $nguoiDung->createToken('web')->plainTextToken;
        $nguoiDung->forceFill(['trang_thai' => 'SUSPENDED'])->save();

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản hiện không hoạt động.');
    }

    public function test_sai_vai_tro_403(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'app.role:NGUOI_GIU_TRE'])
            ->get('/api/_test/chi-nguoi-giu-tre', fn () => ['ok' => true]);

        $phuHuynh = NguoiDung::factory()->phuHuynh()->create();
        $nguoiGiuTre = NguoiDung::factory()->nguoiGiuTre()->create();

        $this->withToken($phuHuynh->createToken('web')->plainTextToken)
            ->getJson('/api/_test/chi-nguoi-giu-tre')
            ->assertForbidden()
            ->assertJsonPath('message', 'Bạn không có quyền thực hiện chức năng này.');

        $this->requestMoi();
        $this->withToken($nguoiGiuTre->createToken('web')->plainTextToken)
            ->getJson('/api/_test/chi-nguoi-giu-tre')
            ->assertOk();
    }

    public function test_session_admin_khong_dung_duoc_api(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_trang_dang_nhap_admin_chi_hien_form_khong_co_khung_gioi_thieu_ben_trai(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Đăng nhập quản trị')
            ->assertDontSee('An toàn của bé bắt đầu từ khâu kiểm duyệt.')
            ->assertDontSee('cn-login-aside');
    }
}
