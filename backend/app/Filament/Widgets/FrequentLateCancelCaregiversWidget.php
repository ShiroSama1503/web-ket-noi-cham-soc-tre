<?php

namespace App\Filament\Widgets;

use App\Enums\QuyenAdmin;
use App\Models\DonDatLich;
use App\Models\NguoiGiuTre;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class FrequentLateCancelCaregiversWidget extends TableWidget
{
    protected static ?string $heading = 'Người giữ trẻ hủy sát giờ nhiều · 30 ngày';

    protected function getTableEmptyStateHeading(): ?string
    {
        return 'Không có người giữ trẻ hủy sát giờ nhiều';
    }

    protected function getTableQuery(): Builder
    {
        $recentViolations = DonDatLich::query()
            ->select('nguoi_giu_tre_id')
            ->where('trang_thai', 'CANCELLED')
            ->where('ben_huy', 'NGUOI_GIU_TRE')
            ->whereHas('lichSuTrangThai', fn (Builder $history) => $history
                ->where('trang_thai_moi', 'CANCELLED')
                ->where('ly_do', 'like', '%VI_PHAM_HUY_DUOI_24H%')
                ->where('created_at', '>=', now()->subDays(30)))
            ->groupBy('nguoi_giu_tre_id')
            ->havingRaw('COUNT(*) >= 3');

        return NguoiGiuTre::query()
            ->with('nguoiDung')
            ->withCount(['donDatLich as cancel_count' => fn (Builder $query) => $query
                ->where('trang_thai', 'CANCELLED')
                ->where('ben_huy', 'NGUOI_GIU_TRE')
                ->whereHas('lichSuTrangThai', fn (Builder $history) => $history
                    ->where('trang_thai_moi', 'CANCELLED')
                    ->where('ly_do', 'like', '%VI_PHAM_HUY_DUOI_24H%')
                    ->where('created_at', '>=', now()->subDays(30)))])
            ->whereIn('id', $recentViolations)
            ->orderByDesc('cancel_count');
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('nguoiDung.ho_ten')->label('Người giữ trẻ')->searchable(),
            TextColumn::make('cancel_count')->label('Số lần hủy sát giờ')->badge()->color('danger'),
            TextColumn::make('diem_danh_gia_tb')->label('Điểm đánh giá')->numeric(decimalPlaces: 1),
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->coQuyen(QuyenAdmin::DASHBOARD_VAN_HANH);
    }
}
