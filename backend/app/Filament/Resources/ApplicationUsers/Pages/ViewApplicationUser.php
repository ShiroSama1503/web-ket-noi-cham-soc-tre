<?php

namespace App\Filament\Resources\ApplicationUsers\Pages;

use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiTaiKhoan;
use App\Filament\Resources\ApplicationUsers\ApplicationUserResource;
use App\Models\NguoiDung;
use App\Models\User;
use App\Services\ApplicationUserAdminService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewApplicationUser extends ViewRecord
{
    protected static string $resource = ApplicationUserResource::class;

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();
        $admin = auth()->user();
        $canManage = $admin instanceof User && $admin->coQuyen(QuyenAdmin::KHOA_TAI_KHOAN_UNG_DUNG);

        return [
            Action::make('lock')
                ->label('Khóa tài khoản')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận khóa tài khoản')
                ->schema([
                    Textarea::make('ly_do_khoa')
                        ->label('Lý do khóa')
                        ->required()
                        ->maxLength(2000),
                ])
                ->visible(fn (): bool => $canManage && $record->trang_thai === TrangThaiTaiKhoan::ACTIVE)
                ->action(function (array $data) use ($record, $admin): void {
                    abort_unless($record instanceof NguoiDung && $admin instanceof User, 403);
                    app(ApplicationUserAdminService::class)->khoa($record, $admin, $data['ly_do_khoa']);
                    Notification::make()->success()->title('Đã khóa tài khoản')->send();
                    $this->record->refresh();
                }),
            Action::make('unlock')
                ->label('Mở khóa')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận mở khóa tài khoản')
                ->visible(fn (): bool => $canManage && $record->trang_thai !== TrangThaiTaiKhoan::ACTIVE)
                ->action(function () use ($record, $admin): void {
                    abort_unless($record instanceof NguoiDung && $admin instanceof User, 403);
                    app(ApplicationUserAdminService::class)->moKhoa($record, $admin);
                    Notification::make()->success()->title('Đã mở khóa tài khoản')->send();
                    $this->record->refresh();
                }),
            Action::make('sendSystemNotification')
                ->label('Gửi thông báo hệ thống')
                ->icon('heroicon-o-bell')
                ->schema([
                    TextInput::make('tieu_de')->label('Tiêu đề')->required()->maxLength(180),
                    Textarea::make('noi_dung')->label('Nội dung')->required()->maxLength(10000),
                ])
                ->visible(fn (): bool => $admin instanceof User && $admin->coQuyen(QuyenAdmin::XEM_TAI_KHOAN_UNG_DUNG))
                ->action(function (array $data) use ($record, $admin): void {
                    abort_unless($record instanceof NguoiDung && $admin instanceof User, 403);
                    app(ApplicationUserAdminService::class)->guiThongBao($record, $admin, $data['tieu_de'], $data['noi_dung']);
                    Notification::make()->success()->title('Đã gửi thông báo hệ thống')->send();
                }),
        ];
    }
}
