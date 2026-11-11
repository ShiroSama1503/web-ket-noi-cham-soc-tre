<?php

namespace Tests\Feature;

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
    }
}
