<?php

namespace App\Filament\Resources\PaymentSettings\Pages;

use App\Filament\Resources\PaymentSettings\PaymentSettingsResource;
use App\Filament\Resources\PaymentSettings\Widgets\PaymentSettingsHistory;
use App\Models\LichSuCaiDatThanhToan;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditPaymentSettings extends EditRecord
{
    protected static string $resource = PaymentSettingsResource::class;

    protected function getFooterWidgets(): array
    {
        return [PaymentSettingsHistory::class];
    }

    /** Tải lại trang sau khi lưu để bảng lịch sử hiện dòng mới. */
    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }

    protected function afterSave(): void
    {
        // Chỉ ghi lịch sử khi thật sự đổi giá trị (06 §3.6d).
        if (! $this->record->wasChanged(LichSuCaiDatThanhToan::COT)) {
            return;
        }

        LichSuCaiDatThanhToan::create([
            'admin_id' => auth()->id(),
            ...$this->record->only(LichSuCaiDatThanhToan::COT),
        ]);

        Log::channel('admin')->info('Cập nhật cài đặt thanh toán', [
            'admin_id' => auth()->id(),
            'settings' => $this->record->only([
                'ty_le_coc',
                'ty_le_phi_nen_tang',
                'gio_mien_phi_huy',
                'gio_huy_muon',
                'gio_khieu_nai',
                'ty_le_phi_huy_muon',
                'ty_le_phi_huy_sat_gio',
            ]),
        ]);
    }
}
