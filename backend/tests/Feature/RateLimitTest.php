<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Giới hạn tần suất khi đi qua proxy Next (01 §4.1): mỗi người dùng một bộ đếm riêng,
 * và IP lấy từ X-Forwarded-For của proxy tin cậy.
 */
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);
    }

    private function token(string $email): string
    {
        return NguoiDung::where('email', $email)->firstOrFail()->createToken('t')->plainTextToken;
    }

    public function test_moi_nguoi_dung_mot_bo_dem_du_cung_ip_proxy(): void
    {
        $a = $this->token('parent1@demo.local');
        $b = $this->token('caregiver1@demo.local');

        $this->withHeader('Authorization', "Bearer {$a}")->getJson('/api/auth/me')->assertOk();
        $this->withHeader('Authorization', "Bearer {$a}")->getJson('/api/auth/me')->assertHeader('X-RateLimit-Remaining', '118');

        $this->app['auth']->forgetGuards();
        // Người dùng khác, cùng IP (server Next) → bộ đếm riêng, chưa bị trừ.
        $this->withHeader('Authorization', "Bearer {$b}")->getJson('/api/auth/me')->assertHeader('X-RateLimit-Remaining', '119');
    }

    public function test_ip_lay_tu_x_forwarded_for_cua_proxy_tin_cay(): void
    {
        $dangKy = fn (string $ip, int $i) => $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-For', $ip)
            ->postJson('/api/auth/register', ['email' => "khong-hop-le-{$i}"]);

        // 3 lần/phút theo IP: IP thứ nhất hết lượt…
        foreach (range(1, 3) as $i) {
            $dangKy('203.0.113.10', $i)->assertStatus(422);
        }
        $dangKy('203.0.113.10', 4)->assertStatus(429);
        // …nhưng người dùng khác (IP khác) phía sau cùng proxy vẫn đăng ký được.
        $dangKy('203.0.113.20', 5)->assertStatus(422);
    }

    public function test_khong_tin_x_forwarded_for_tu_nguon_la(): void
    {
        $dangKy = fn (string $ip, int $i) => $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->withHeader('X-Forwarded-For', $ip)
            ->postJson('/api/auth/register', ['email' => "x-{$i}"]);

        foreach (range(1, 3) as $i) {
            $dangKy("203.0.113.{$i}", $i)->assertStatus(422);
        }
        // Đổi X-Forwarded-For không lách được giới hạn khi gọi thẳng từ IP không tin cậy.
        $dangKy('203.0.113.99', 4)->assertStatus(429);
    }
}
