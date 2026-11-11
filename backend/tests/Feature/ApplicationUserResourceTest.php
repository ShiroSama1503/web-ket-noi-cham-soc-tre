<?php

namespace Tests\Feature;

use App\Enums\TrangThaiTaiKhoan;
use App\Filament\Resources\ApplicationUsers\Pages\ViewApplicationUser;
use App\Models\NguoiDung;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationUserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_khoa_tai_khoan_thu_hoi_token_va_gui_thong_bao(): void
    {
        $user = NguoiDung::factory()->phuHuynh()->create();
        $token = $user->createToken('test-token');
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $this->actingAs($admin);

        Livewire::test(ViewApplicationUser::class, ['record' => $user->id])
            ->callAction('lock', ['ly_do_khoa' => 'Cần xác minh giao dịch đáng ngờ.']);

        $this->assertSame(TrangThaiTaiKhoan::SUSPENDED, $user->fresh()->trang_thai);
        $this->assertSame('Cần xác minh giao dịch đáng ngờ.', $user->fresh()->ly_do_khoa);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseHas('thong_bao', [
            'nguoi_dung_id' => $user->id,
            'loai_thong_bao' => 'HE_THONG',
            'tieu_de' => 'Tài khoản của bạn đã bị tạm khóa',
        ]);
    }

    public function test_admin_mo_khoa_tai_khoan_va_xoa_ly_do(): void
    {
        $user = NguoiDung::factory()->biKhoa()->phuHuynh()->create();
        $this->actingAs(User::factory()->create(['role' => 'ADMIN']));

        Livewire::test(ViewApplicationUser::class, ['record' => $user->id])
            ->callAction('unlock');

        $this->assertSame(TrangThaiTaiKhoan::ACTIVE, $user->fresh()->trang_thai);
        $this->assertNull($user->fresh()->ly_do_khoa);
    }

    public function test_tai_chinh_chi_duoc_xem_va_khong_co_hanh_dong_khoa(): void
    {
        $user = NguoiDung::factory()->phuHuynh()->create();
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']));

        $this->get('/admin/application-users')
            ->assertOk()
            ->assertSee($user->ho_ten);

        Livewire::test(ViewApplicationUser::class, ['record' => $user->id])
            ->assertActionHidden('lock')
            ->assertActionVisible('sendSystemNotification');
    }

    public function test_gui_thong_bao_he_thong_tu_trang_nguoi_dung(): void
    {
        $user = NguoiDung::factory()->phuHuynh()->create();
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        Livewire::test(ViewApplicationUser::class, ['record' => $user->id])
            ->callAction('sendSystemNotification', [
                'tieu_de' => 'Cập nhật chính sách',
                'noi_dung' => 'Vui lòng đọc nội dung cập nhật trong ứng dụng.',
            ]);

        $this->assertDatabaseHas('thong_bao', [
            'nguoi_dung_id' => $user->id,
            'loai_thong_bao' => 'HE_THONG',
            'tieu_de' => 'Cập nhật chính sách',
        ]);
    }
}
