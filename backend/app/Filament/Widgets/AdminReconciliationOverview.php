<?php

namespace App\Filament\Widgets;

use App\Enums\QuyenAdmin;
use App\Models\KetQuaDoiSoat;
use App\Models\User;
use App\Services\BusinessTime;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminReconciliationOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Đối soát gần nhất';

    protected int|array|null $columns = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->coQuyen(QuyenAdmin::XEM_GIAO_DICH);
    }

    protected function getStats(): array
    {
        $result = KetQuaDoiSoat::ganNhat();

        if (! $result) {
            return [Stat::make('Chưa có kết quả đối soát', 'Chạy payments:reconcile')->color('gray')];
        }

        return [
            Stat::make(
                'Đối soát gần nhất',
                $result->khop ? 'Khớp' : 'Lệch '.$result->so_lech.' điểm',
            )
                ->description(BusinessTime::toLocal($result->thoi_diem)->format('d/m/Y H:i').' · Tiền giữ: '.number_format($result->tien_dang_tam_giu, 0, ',', '.').' ₫')
                ->color($result->khop ? 'success' : 'danger')
                ->url('/admin/reconciliation-runs'),
        ];
    }
}
