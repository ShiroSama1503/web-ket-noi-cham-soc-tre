<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDaKhaiBao;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** 08 §2.1 — quét toàn bộ route API: chưa đăng nhập → 401, sai vai trò → 403. Route mới được tự kiểm tra. */
class PhanQuyenApiTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    /** Route cố ý công khai (04). Thêm route công khai mới phải khai báo ở đây. */
    private const CONG_KHAI = [
        'GET api/health', 'GET api/skills/categories', 'GET api/locations/provinces', 'GET api/locations/wards',
        'GET api/caregivers', 'GET api/caregivers/compare', 'GET api/caregivers/{id}', 'GET api/caregivers/{id}/free-time',
        'POST api/auth/register', 'POST api/auth/login', 'GET api/auth/email/verify/{id}/{hash}', 'POST api/auth/email/resend',
        'POST api/auth/forgot-password', 'POST api/auth/reset-password',
        'POST api/payments/webhook',      // xác thực bằng X-Webhook-Secret
        'GET api/files/private/{path}',   // xác thực bằng URL ký
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['carenest.api_rate_per_minute' => 10000]); // quét nhiều route trong 1 test
    }

    public function test_chi_cac_route_da_khai_bao_moi_duoc_cong_khai(): void
    {
        $khongYeuCauDangNhap = $this->routeApi()
            ->reject(fn (RouteDaKhaiBao $r) => in_array('auth:sanctum', $r->gatherMiddleware(), true))
            ->map(fn (RouteDaKhaiBao $r) => $r->methods()[0].' '.$r->uri());

        $this->assertEqualsCanonicalizing(self::CONG_KHAI, $khongYeuCauDangNhap->values()->all());
    }

    public function test_chua_dang_nhap_nhan_401_o_moi_route_rieng_tu(): void
    {
        $routes = $this->routeRiengTu();
        $this->assertGreaterThanOrEqual(69, $routes->count());

        foreach ($routes as $route) {
            $this->app['auth']->forgetGuards();

            $res = $this->json($route->methods()[0], $this->duongDan($route));

            $this->assertSame(401, $res->status(), "{$route->methods()[0]} {$route->uri()}: ".$res->getContent());
        }
    }

    public function test_sai_vai_tro_nhan_403(): void
    {
        $nguoiDungSaiVaiTro = [
            'PHU_HUYNH' => $this->nguoiGiuTre(),
            'NGUOI_GIU_TRE' => $this->phuHuynh(),
        ];
        $daKiem = 0;

        foreach ($this->routeRiengTu() as $route) {
            $vaiTroDuocPhep = $this->vaiTroDuocPhep($route);
            if (count($vaiTroDuocPhep) !== 1) {
                continue; // mở cho cả hai vai trò ứng dụng
            }

            $res = $this->dangNhap($nguoiDungSaiVaiTro[$vaiTroDuocPhep[0]])->json($route->methods()[0], $this->duongDan($route));

            $this->assertSame(403, $res->status(), "{$route->methods()[0]} {$route->uri()}: ".$res->getContent());
            $daKiem++;
        }

        $this->assertGreaterThanOrEqual(30, $daKiem);
    }

    /** @return Collection<int, RouteDaKhaiBao> */
    private function routeApi(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())->filter(fn (RouteDaKhaiBao $r) => str_starts_with($r->uri(), 'api/'))->values();
    }

    /** @return Collection<int, RouteDaKhaiBao> */
    private function routeRiengTu(): Collection
    {
        return $this->routeApi()->filter(fn (RouteDaKhaiBao $r) => in_array('auth:sanctum', $r->gatherMiddleware(), true))->values();
    }

    /** @return list<string> vai trò khai báo ở middleware app.role:…; rỗng = không giới hạn vai trò. */
    private function vaiTroDuocPhep(RouteDaKhaiBao $route): array
    {
        $middleware = collect($route->gatherMiddleware())->filter(fn ($m) => is_string($m) && str_starts_with($m, 'app.role:'))->last();

        return $middleware ? explode(',', substr($middleware, strlen('app.role:'))) : [];
    }

    private function duongDan(RouteDaKhaiBao $route): string
    {
        return '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
    }
}
