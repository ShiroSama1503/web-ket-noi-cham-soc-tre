<?php

namespace Tests\Feature;

use App\Models\PhuongXa;
use App\Models\TinhThanh;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeographyResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_quan_ly_dia_gioi_con_moderator_va_finance_bi_tu_choi(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN']))
            ->get('/admin/provinces')
            ->assertOk()
            ->assertSee('Tỉnh / thành phố');

        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']))
            ->get('/admin/provinces')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'FINANCE']))
            ->get('/admin/wards')
            ->assertForbidden();
    }

    public function test_dia_gioi_co_the_tao_sua_va_vo_hieu_hoa(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'SUPER_ADMIN']));
        $province = TinhThanh::create([
            'ten' => 'Tỉnh thử nghiệm',
            'ma_dinh_danh' => 'TEST-PROVINCE',
            'dang_hoat_dong' => true,
        ]);
        $ward = PhuongXa::create([
            'tinh_thanh_id' => $province->id,
            'ten' => 'Phường thử nghiệm',
            'ma_dinh_danh' => 'TEST-WARD',
            'dang_hoat_dong' => true,
        ]);

        $ward->update(['dang_hoat_dong' => false]);

        $this->assertDatabaseHas('tinh_thanh', ['id' => $province->id, 'dang_hoat_dong' => true]);
        $this->assertDatabaseHas('phuong_xa', ['id' => $ward->id, 'dang_hoat_dong' => false]);
        $this->assertFalse($this->app['auth']->user()->can('delete', $province));
        $this->assertTrue($this->app['auth']->user()->can('delete', $ward));
    }
}
