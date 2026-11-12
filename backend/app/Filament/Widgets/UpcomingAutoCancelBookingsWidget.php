<?php

namespace App\Filament\Widgets;

use App\Enums\QuyenAdmin;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\DonDatLich;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class UpcomingAutoCancelBookingsWidget extends TableWidget
{
    protected static ?string $heading = 'Đơn sắp tự hủy';

    protected function getTableEmptyStateHeading(): ?string
    {
        return 'Không có đơn sắp tự hủy';
    }

    protected function getTableQuery(): Builder
    {
        $now = now();
        $deadline = $now->copy()->addHours(6);

        return DonDatLich::query()
            ->with(['phuHuynh.nguoiDung', 'nguoiGiuTre.nguoiDung'])
            ->where(function (Builder $query) use ($now, $deadline): void {
                $query->where(function (Builder $pending) use ($now, $deadline): void {
                    $pending->where('trang_thai', 'PENDING')
                        ->whereBetween('han_phan_hoi', [$now, $deadline]);
                })->orWhere(function (Builder $accepted) use ($now, $deadline): void {
                    $accepted->where('trang_thai', 'ACCEPTED')
                        ->whereBetween('han_thanh_toan_coc', [$now, $deadline]);
                })->orWhere(function (Builder $confirmed) use ($now, $deadline): void {
                    $confirmed->where('trang_thai', 'CONFIRMED')
                        ->where('so_tien_da_tra', '>', 0)
                        ->whereColumn('so_tien_da_tra', '<', 'tong_tien')
                        ->whereBetween('han_thanh_toan_con_lai', [$now, $deadline]);
                });
            })
            ->orderByRaw('LEAST(han_phan_hoi, han_thanh_toan_coc, han_thanh_toan_con_lai)');
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('id')
                ->label('Đơn')
                ->formatStateUsing(fn (int $state): string => '#'.$state)
                ->url(fn (DonDatLich $record): string => BookingResource::getUrl('view', ['record' => $record->id]))
                ->color('primary'),
            TextColumn::make('trang_thai')->label('Trạng thái')->badge(),
            TextColumn::make('phuHuynh.nguoiDung.ho_ten')->label('Phụ huynh'),
            TextColumn::make('nguoiGiuTre.nguoiDung.ho_ten')->label('Người giữ trẻ'),
            TextColumn::make('han_thanh_toan_coc')->label('Hạn cọc')->dateTime('d/m H:i')->placeholder('—'),
            TextColumn::make('han_thanh_toan_con_lai')->label('Hạn còn lại')->dateTime('d/m H:i')->placeholder('—'),
            TextColumn::make('han_phan_hoi')->label('Hạn phản hồi')->dateTime('d/m H:i')->placeholder('—'),
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->coQuyen(QuyenAdmin::DASHBOARD_VAN_HANH);
    }
}
