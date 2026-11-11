<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiDon;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\DonDatLich;
use App\Models\User;
use App\Services\CancellationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Log;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('adminCancel')
                ->label('Hủy đơn & hoàn 100%')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận hủy đơn')
                ->schema([
                    Textarea::make('ly_do')
                        ->label('Lý do hủy')
                        ->required()
                        ->maxLength(2000),
                ])
                ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::HUY_DON)
                    && in_array($this->getRecord()->trang_thai, [TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED], true))
                ->action(function (array $data): void {
                    $admin = auth()->user();
                    $record = $this->getRecord();
                    abort_unless($admin instanceof User && $record instanceof DonDatLich, 403);
                    $admin->can('cancel', $record) ?: abort(403);

                    app(CancellationService::class)->huyBoiAdmin($record, $admin, $data['ly_do']);
                    Log::channel('admin')->notice('Hủy đơn đặt lịch', [
                        'admin_id' => $admin->id,
                        'don_dat_lich_id' => $record->id,
                        'hanh_dong' => 'huy_don_hoan_100',
                    ]);
                    Notification::make()->success()->title('Đã hủy đơn và hoàn tiền theo nghiệp vụ')->send();
                    $this->record->refresh();
                }),
        ];
    }
}
