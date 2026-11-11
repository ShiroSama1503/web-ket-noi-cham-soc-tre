<?php

namespace Tests\Feature;

use App\Models\KhieuNai;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

class DisputeResourceTest extends TestCase
{
    use RefreshDatabase;
    use TaoDuLieuMau;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_finance_chi_xem_duoc_khieu_nai_va_so_tien(): void
    {
        $dispute = $this->dispute();
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']));

        $this->get("/admin/disputes/{$dispute->id}")
            ->assertOk()
            ->assertSee('Tiền của đơn')
            ->assertSee('240.000')
            ->assertDontSee('Nhận xử lý')
            ->assertDontSee('Quyết định khiếu nại');
    }

    public function test_moderator_duoc_quyet_dinh_nhung_khong_thay_so_tien(): void
    {
        $dispute = $this->dispute();
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        $this->get("/admin/disputes/{$dispute->id}")
            ->assertOk()
            ->assertDontSee('Tiền của đơn')
            ->assertDontSee('240.000')
            ->assertSee('Nhận xử lý');
    }

    private function dispute(): KhieuNai
    {
        $parent = $this->phuHuynh();
        $child = $parent->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé Mai',
            'ngay_sinh' => '2021-01-01',
        ]);
        $caregiver = $this->nguoiGiuTre()->nguoiGiuTre;
        $booking = $this->donDatLich($child, $caregiver, 'CONFIRMED');

        return KhieuNai::create([
            'don_dat_lich_id' => $booking->id,
            'nguoi_tao_id' => $parent->id,
            'loai' => 'CHAT_LUONG',
            'mo_ta' => 'Chất lượng chăm sóc chưa như thỏa thuận.',
            'trang_thai' => 'MO',
        ]);
    }
}
