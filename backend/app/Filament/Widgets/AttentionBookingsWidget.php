<?php

namespace App\Filament\Widgets;

use App\Enums\QuyenAdmin;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\RecurringBookings\RecurringBookingResource;
use App\Models\DanhGiaPhanHoi;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AttentionBookingsWidget extends TableWidget
{
    protected static ?string $heading = 'Ca cần chú ý · đánh giá dưới 3 sao';

    protected int|string|array $columnSpan = 'full';

    protected function getTableEmptyStateHeading(): ?string
    {
        return 'Không có ca nào bị đánh giá dưới 3 sao';
    }

    protected function getTableQuery(): Builder
    {
        return DanhGiaPhanHoi::query()
            ->with(['donDatLich', 'lichDinhKy', 'nguoiDuocDanhGia'])
            ->where('bi_an', false)
            ->where('diem_tong', '<', 3)
            ->where('created_at', '>=', now()->subDays(30));
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('don_dat_lich_id')
                ->label('Đơn')
                ->formatStateUsing(fn ($state, DanhGiaPhanHoi $record): string => $record->lich_dinh_ky_id
                    ? 'Chuỗi DK'.$record->lich_dinh_ky_id
                    : '#'.$record->don_dat_lich_id)
                ->url(fn (DanhGiaPhanHoi $record): string => $record->lich_dinh_ky_id
                    ? RecurringBookingResource::getUrl('view', ['record' => $record->lich_dinh_ky_id])
                    : BookingResource::getUrl('view', ['record' => $record->don_dat_lich_id]))
                ->color('primary'),
            TextColumn::make('nguoiDuocDanhGia.ho_ten')->label('Người giữ trẻ')->searchable(),
            TextColumn::make('diem_tong')->label('Điểm')->badge()->color('danger'),
            TextColumn::make('nhan_xet')->label('Nhận xét')->limit(80)->placeholder('Không có nhận xét'),
            TextColumn::make('created_at')->label('Ngày đánh giá')->dateTime('d/m/Y H:i'),
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->coQuyen(QuyenAdmin::DASHBOARD_VAN_HANH);
    }
}
