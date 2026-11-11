<?php

namespace App\Filament\Resources\PaymentSettings\Pages;

use App\Filament\Resources\PaymentSettings\PaymentSettingsResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditPaymentSettings extends EditRecord
{
    protected static string $resource = PaymentSettingsResource::class;

    protected function afterSave(): void
    {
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
