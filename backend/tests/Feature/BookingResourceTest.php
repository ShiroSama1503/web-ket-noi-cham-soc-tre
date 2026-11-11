<?php

namespace Tests\Feature;

use App\Enums\LoaiTacNhan;
use App\Enums\TrangThaiDon;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\LichSuTrangThaiDon;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

class BookingResourceTest extends TestCase
{
    use RefreshDatabase;
    use TaoDuLieuMau;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_huy_don_qua_cancellation_service_va_ghi_lich_su_admin(): void
    {
        $parent = $this->phuHuynh();
        $child = $parent->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé An',
            'ngay_sinh' => '2022-01-01',
        ]);
        $caregiver = $this->nguoiGiuTre()->nguoiGiuTre;
        $booking = $this->donDatLich($child, $caregiver, 'ACCEPTED');
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $this->actingAs($admin);

        Livewire::test(ViewBooking::class, ['record' => $booking->id])
            ->callAction('adminCancel', ['ly_do' => 'Yêu cầu xác minh lại thông tin.']);

        $this->assertSame(TrangThaiDon::CANCELLED, $booking->fresh()->trang_thai);
        $this->assertSame(LoaiTacNhan::ADMIN, LichSuTrangThaiDon::query()
            ->where('don_dat_lich_id', $booking->id)
            ->latest('id')
            ->value('loai_tac_nhan'));
        $this->assertDatabaseHas('lich_su_trang_thai_don', [
            'don_dat_lich_id' => $booking->id,
            'admin_id' => $admin->id,
            'ly_do' => 'Yêu cầu xác minh lại thông tin.',
        ]);
    }

    public function test_moderator_khong_thay_so_tien_va_khong_duoc_huy_don(): void
    {
        $parent = $this->phuHuynh();
        $child = $parent->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé Bình',
            'ngay_sinh' => '2021-01-01',
        ]);
        $caregiver = $this->nguoiGiuTre()->nguoiGiuTre;
        $booking = $this->donDatLich($child, $caregiver, 'CONFIRMED');
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        $this->get("/admin/bookings/{$booking->id}")
            ->assertOk()
            ->assertDontSee('Tiền của đơn')
            ->assertDontSee('Hủy đơn & hoàn 100%');
    }

    public function test_finance_duoc_tra_cuu_don_va_xem_khoi_tien(): void
    {
        $parent = $this->phuHuynh();
        $child = $parent->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé Chi',
            'ngay_sinh' => '2020-01-01',
        ]);
        $caregiver = $this->nguoiGiuTre()->nguoiGiuTre;
        $booking = $this->donDatLich($child, $caregiver, 'CONFIRMED');
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']));

        $this->get("/admin/bookings/{$booking->id}")
            ->assertOk()
            ->assertSee('Tiền của đơn')
            ->assertSee('240.000');
    }
}
