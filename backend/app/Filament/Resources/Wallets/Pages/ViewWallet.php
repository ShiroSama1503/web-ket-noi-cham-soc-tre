<?php

namespace App\Filament\Resources\Wallets\Pages;

use App\Enums\QuyenAdmin;
use App\Filament\Resources\Wallets\WalletResource;
use App\Models\NguoiDung;
use App\Models\User;
use App\Services\WalletService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewWallet extends ViewRecord
{
    protected static string $resource = WalletResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('adjustBalance')
                ->label('Điều chỉnh số dư')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận điều chỉnh số dư')
                ->schema([
                    Select::make('huong')
                        ->label('Loại điều chỉnh')
                        ->options(['cong' => 'Cộng vào ví', 'tru' => 'Trừ khỏi ví'])
                        ->required(),
                    TextInput::make('so_tien')
                        ->label('Số tiền (₫)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required(),
                    TextInput::make('ghi_chu')
                        ->label('Ghi chú')
                        ->required()
                        ->maxLength(255),
                ])
                ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DIEU_CHINH_VI) ?? false)
                ->action(function (array $data): void {
                    $admin = auth()->user();
                    $record = $this->getRecord();
                    abort_unless($admin instanceof User && $record instanceof NguoiDung, 403);
                    $amount = (int) $data['so_tien'] * ($data['huong'] === 'tru' ? -1 : 1);
                    app(WalletService::class)->dieuChinhBoiAdmin($record, $admin, $amount, $data['ghi_chu']);
                    Notification::make()->success()->title('Đã điều chỉnh số dư ví')->send();
                    $this->record->refresh();
                }),
        ];
    }
}
