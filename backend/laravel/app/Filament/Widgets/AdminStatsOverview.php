<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminStatsOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN', 'FINANCE'], true);
    }

    protected function getStats(): array
    {
        if (auth()->user()?->role === 'FINANCE') {
            if (! Schema::hasTable('giao_dich_thanh_toan')) {
                return [];
            }

            $gmv = DB::table('giao_dich_thanh_toan')
                ->whereIn('loai_giao_dich', ['DAT_COC', 'THANH_TOAN_CON_LAI'])
                ->where('trang_thai', 'SUCCEEDED')
                ->sum('so_tien');
            $platformRevenue = DB::table('giao_dich_thanh_toan')
                ->where('loai_giao_dich', 'PHI_NEN_TANG')
                ->where('trang_thai', 'SUCCEEDED')
                ->sum('so_tien');

            return [
                Stat::make('Tổng giá trị dịch vụ', number_format((float) $gmv, 0, ',', '.').' ₫'),
                Stat::make('Doanh thu nền tảng', number_format((float) $platformRevenue, 0, ',', '.').' ₫')
                    ->color('success'),
            ];
        }

        $activeUsers = DB::table('nguoi_dung')
            ->where('trang_thai', 'ACTIVE')
            ->count();
        $completedBookings = DB::table('don_dat_lich')
            ->where('trang_thai', 'COMPLETED')
            ->count();
        $bookingsThisMonth = DB::table('don_dat_lich')
            ->where('created_at', '>=', now()->startOfMonth())
            ->whereIn('trang_thai', ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED'])
            ->count();

        $activeBookings = DB::table('don_dat_lich')
            ->whereIn('trang_thai', ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS', 'WAITING_PARENT_CONFIRMATION'])
            ->count();

        $stats = [
            Stat::make('Người dùng đang hoạt động', $activeUsers)->color('success'),
            Stat::make(
                'Hồ sơ KYC chờ duyệt',
                DB::table('bang_cap_xac_thuc')->where('trang_thai_duyet', 'PENDING')->count(),
            )->color('warning'),
            Stat::make('Ca đặt lịch trong tháng', $bookingsThisMonth),
            Stat::make('Đơn hoàn thành', $completedBookings)->color('success'),
            Stat::make('Đơn đang xử lý', $activeBookings),
        ];

        if (Schema::hasTable('giao_dich_thanh_toan')) {
            $gmv = DB::table('giao_dich_thanh_toan')
                ->whereIn('loai_giao_dich', ['DAT_COC', 'THANH_TOAN_CON_LAI'])
                ->where('trang_thai', 'SUCCEEDED')
                ->sum('so_tien');
            $platformRevenue = DB::table('giao_dich_thanh_toan')
                ->where('loai_giao_dich', 'PHI_NEN_TANG')
                ->where('trang_thai', 'SUCCEEDED')
                ->sum('so_tien');

            $stats[] = Stat::make('Tổng giá trị dịch vụ', number_format((float) $gmv, 0, ',', '.').' ₫');
            $stats[] = Stat::make('Doanh thu tiền cọc nền tảng', number_format((float) $platformRevenue, 0, ',', '.').' ₫')
                ->color('success');
        }

        return $stats;
    }
}
