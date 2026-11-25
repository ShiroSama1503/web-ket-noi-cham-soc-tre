<?php

namespace App\Filament\Resources\KycDocuments\Pages;

use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiDuyet;
use App\Enums\TrangThaiKyc;
use App\Exceptions\LoiNghiepVu;
use App\Filament\Resources\KycDocuments\KycDocumentResource;
use App\Models\BangCapXacThuc;
use App\Models\User;
use App\Services\KycService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewKycDocument extends ViewRecord
{
    protected static string $resource = KycDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label('Duyệt giấy tờ này')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận duyệt giấy tờ')
                ->visible(fn (): bool => $this->canReview()
                    && ($this->getRecord()->trang_thai_duyet === TrangThaiDuyet::PENDING
                        || $this->isReviewActionMounted('approve')))
                ->action(function (): void {
                    try {
                        app(KycService::class)->duyet($this->getRecord(), $this->currentAdmin());
                    } catch (LoiNghiepVu $e) {
                        $this->getRecord()->refresh();
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Đã duyệt giấy tờ')->send();
                }),
            Action::make('reject')
                ->label('Từ chối giấy tờ này')
                ->color('danger')
                ->modalHeading('Từ chối giấy tờ xác minh')
                ->schema([
                    Textarea::make('ly_do_tu_choi')
                        ->label('Lý do từ chối')
                        ->required()
                        ->maxLength(KycService::LY_DO_TOI_DA)
                        ->helperText('Gợi ý: Bằng cấp chưa công chứng; CCCD mờ, không đọc được; Thông tin không khớp; Giấy tờ hết hạn.'),
                ])
                ->visible(fn (): bool => $this->canReview()
                    && $this->getRecord()->trang_thai_duyet === TrangThaiDuyet::PENDING)
                ->action(function (array $data): void {
                    app(KycService::class)->tuChoi(
                        $this->getRecord(),
                        $this->currentAdmin(),
                        $data['ly_do_tu_choi'],
                    );
                    Notification::make()->success()->title('Đã từ chối giấy tờ')->send();
                }),
            Action::make('approveAll')
                ->label('Phê duyệt tất cả & Cấp Verified Badge')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->canReview()
                    && ($this->getRecord()->nguoiGiuTre->bangCap
                        ->contains(fn (BangCapXacThuc $document): bool => $document->trang_thai_duyet === TrangThaiDuyet::PENDING)
                        || $this->isReviewActionMounted('approveAll')))
                ->action(function (): void {
                    try {
                        app(KycService::class)->duyetTatCa($this->getRecord()->nguoiGiuTre, $this->currentAdmin());
                    } catch (LoiNghiepVu $e) {
                        $this->getRecord()->refresh();
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Đã duyệt toàn bộ giấy tờ đang chờ')->send();
                }),
            Action::make('revokeVerification')
                ->label('Hủy xác minh')
                ->color('danger')
                ->schema([
                    Textarea::make('ly_do_huy_xac_minh')
                        ->label('Lý do hủy xác minh')
                        ->required()
                        ->maxLength(KycService::LY_DO_TOI_DA),
                ])
                ->visible(fn (): bool => $this->canRevoke()
                    && $this->getRecord()->nguoiGiuTre->trang_thai_kyc === TrangThaiKyc::VERIFIED)
                ->action(function (array $data): void {
                    app(KycService::class)->huyXacMinh(
                        $this->getRecord()->nguoiGiuTre,
                        $this->currentAdmin(),
                        $data['ly_do_huy_xac_minh'],
                    );
                    Notification::make()->success()->title('Đã hủy xác minh')->send();
                }),
        ];
    }

    private function canReview(): bool
    {
        return $this->currentAdmin()->coQuyen(QuyenAdmin::KIEM_DUYET_KYC);
    }

    private function isReviewActionMounted(string $name): bool
    {
        return collect($this->mountedActions ?? [])
            ->contains(fn (array $action): bool => ($action['name'] ?? null) === $name);
    }

    private function canRevoke(): bool
    {
        return $this->currentAdmin()->coQuyen(QuyenAdmin::HUY_XAC_MINH_KYC);
    }

    private function currentAdmin(): User
    {
        $admin = auth()->user();

        abort_unless($admin instanceof User, 403);

        return $admin;
    }
}
