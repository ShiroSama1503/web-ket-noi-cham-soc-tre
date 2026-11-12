<?php

namespace App\Filament\Resources\PaymentSettings\Widgets;

use App\Enums\QuyenAdmin;
use App\Models\LichSuCaiDatThanhToan;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Lịch sử thay đổi cài đặt thanh toán (06 §3.6d). Đặt ngoài app/Filament/Widgets để không hiện trên dashboard. */
class PaymentSettingsHistory extends TableWidget
{
    protected static ?string $heading = 'Lịch sử thay đổi';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(LichSuCaiDatThanhToan::query()->with('admin:id,name'))
            ->defaultSort('id', 'desc')
            ->paginated([10])
            ->emptyStateHeading('Chưa có thay đổi nào')
            ->columns([
                TextColumn::make('created_at')->label('Thời điểm')->dateTime(),
                TextColumn::make('admin.name')->label('Người sửa')->placeholder('Giá trị ban đầu'),
                TextColumn::make('ty_le_coc')->label('Cọc')->suffix('%'),
                TextColumn::make('ty_le_phi_nen_tang')->label('Phí nền tảng')->suffix('%'),
                TextColumn::make('gio_mien_phi_huy')->label('Miễn phí trước')->suffix(' giờ'),
                TextColumn::make('gio_huy_muon')->label('Mốc sát giờ')->suffix(' giờ'),
                TextColumn::make('ty_le_phi_huy_muon')->label('Phí hủy muộn')->suffix('%'),
                TextColumn::make('ty_le_phi_huy_sat_gio')->label('Phí hủy sát giờ')->suffix('%'),
                TextColumn::make('gio_khieu_nai')->label('Hạn khiếu nại')->suffix(' giờ'),
            ]);
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->coQuyen(QuyenAdmin::CAI_DAT_THANH_TOAN);
    }
}
