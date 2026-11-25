<?php

namespace App\Providers;

use App\Models\BangCapXacThuc;
use App\Models\CaiDatThanhToan;
use App\Models\DanhGiaPhanHoi;
use App\Models\DanhMucKyNang;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\KetQuaDoiSoat;
use App\Models\KhieuNai;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\PhuongXa;
use App\Models\TinhThanh;
use App\Models\User;
use App\Policies\Admin\ApplicationUserPolicy;
use App\Policies\Admin\BookingPolicy;
use App\Policies\Admin\DisputePolicy;
use App\Policies\Admin\GeographyPolicy;
use App\Policies\Admin\KycDocumentPolicy;
use App\Policies\Admin\PaymentSettingsPolicy;
use App\Policies\Admin\PaymentTransactionPolicy;
use App\Policies\Admin\ReconciliationRunPolicy;
use App\Policies\Admin\ReviewPolicy;
use App\Policies\Admin\SkillCategoryPolicy;
use App\Policies\Admin\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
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
        $this->configureLazyLoadingGuard();

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(NguoiDung::class, ApplicationUserPolicy::class);
        Gate::policy(GiaoDichThanhToan::class, PaymentTransactionPolicy::class);
        Gate::policy(KhieuNai::class, DisputePolicy::class);
        Gate::policy(DanhGiaPhanHoi::class, ReviewPolicy::class);
        Gate::policy(TinhThanh::class, GeographyPolicy::class);
        Gate::policy(PhuongXa::class, GeographyPolicy::class);
        Gate::policy(DonDatLich::class, BookingPolicy::class);
        Gate::policy(LichDinhKy::class, BookingPolicy::class);
        Gate::policy(BangCapXacThuc::class, KycDocumentPolicy::class);
        Gate::policy(CaiDatThanhToan::class, PaymentSettingsPolicy::class);
        Gate::policy(KetQuaDoiSoat::class, ReconciliationRunPolicy::class);
        Gate::policy(DanhMucKyNang::class, SkillCategoryPolicy::class);
        $this->configureRateLimiting();
    }

    /** Phát hiện N+1: test ném lỗi; local chỉ ghi log để không làm sập trang khi demo; production tắt. */
    private function configureLazyLoadingGuard(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        if ($this->app->isLocal()) {
            Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
                Log::warning('Lazy load (nghi N+1): '.$model::class.'->'.$relation);
            });
        }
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
