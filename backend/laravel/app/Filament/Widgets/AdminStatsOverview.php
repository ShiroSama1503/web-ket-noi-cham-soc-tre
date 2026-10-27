<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class AdminStatsOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN', 'FINANCE'], true);
    }

    protected function getStats(): array
    {
        $completedBookings = DB::table('don_dat_lich')
            ->where('trang_thai', 'COMPLETED')
            ->count();

        $activeBookings = DB::table('don_dat_lich')
            ->whereIn('trang_thai', ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS', 'WAITING_PARENT_CONFIRMATION'])
            ->count();

        return [
            Stat::make('Tài khoản ứng dụng', DB::table('nguoi_dung')->count()),
            Stat::make(
                'Hồ sơ KYC chờ duyệt',
                DB::table('bang_cap_xac_thuc')->where('trang_thai_duyet', 'PENDING')->count(),
            )->color('warning'),
            Stat::make('Đơn hoàn thành', $completedBookings)->color('success'),
            Stat::make('Đơn đang xử lý', $activeBookings),
        ];
    }
}
