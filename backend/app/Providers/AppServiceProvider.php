<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * 04 §3: api 120/phút/user; register, forgot-password 3/phút/IP.
     * Giới hạn "5 lần đăng nhập sai / phút / (email + IP)" xử lý trong AuthService
     * vì chỉ đếm lần sai, không đếm lần đúng (03 §2.4).
     */
    private function configureRateLimiting(): void
    {
        // Đếm theo người dùng của token Sanctum (guard mặc định là `web` nên user() luôn null với API);
        // chưa đăng nhập thì theo IP thật (qua TRUSTED_PROXIES). Trước đây mọi người dùng sau proxy Next
        // chung 1 bộ đếm theo IP của server Next.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute((int) config('carenest.api_rate_per_minute', 120))
            ->by(($id = $request->user('sanctum')?->getAuthIdentifier()) ? "user:{$id}" : 'ip:'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        RateLimiter::for('forgot-password', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
    }
}
