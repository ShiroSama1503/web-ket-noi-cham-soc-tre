<?php

namespace Tests\Feature;

use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiTamGiu;
use App\Models\DanhGiaPhanHoi;
use App\Models\DonDatLich;
use App\Models\KhieuNai;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Dữ liệu demo 02 §7 chạy sạch và dùng được để đăng nhập (04 §4). */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_demo_va_dang_nhap_tai_khoan_mau(): void
    {
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertTrue(User::where('email', 'superadmin@carenest.local')->first()->canAccessPanel(filament()->getPanel('admin')));
        $this->assertSame(2, NguoiGiuTre::congKhai()->count());

        $token = $this->postJson('/api/auth/login', ['email' => 'parent1@demo.local', 'mat_khau' => 'Demo@123456'])
            ->assertOk()
            ->json('data.token');
        $this->assertNotEmpty($token);

        $this->getJson('/api/skills/categories')->assertJsonPath('count', 10);
        $this->getJson('/api/locations/provinces')->assertJsonPath('count', 3);

        // DemoBookingSeeder (02 §7): mọi trạng thái đơn đều có, tiền đối soát khớp.
        $this->assertEqualsCanonicalizing(
            TrangThaiDon::values(),
            DonDatLich::distinct()->pluck('trang_thai')->map->value->all(),
        );
        $chuoi = LichDinhKy::firstOrFail();
        $this->assertSame(8, $chuoi->tong_so_buoi);
        $this->assertSame(2, $chuoi->buoi->where('trang_thai_tam_giu', TrangThaiTamGiu::DA_GIAI_NGAN)->count());
        $this->assertSame(1, KhieuNai::count());
        $this->assertSame(2, DanhGiaPhanHoi::count());
        $this->assertGreaterThan(0, NguoiDung::where('email', 'parent1@demo.local')->value('so_du_vi'));
        $this->artisan('payments:reconcile')->assertSuccessful();
    }
}
