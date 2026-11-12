<?php

namespace App\Filament\Resources\PaymentSettings\Pages;

use App\Filament\Resources\PaymentSettings\PaymentSettingsResource;
use App\Filament\Resources\PaymentSettings\Widgets\PaymentSettingsHistory;
use Filament\Resources\Pages\ListRecords;

class ListPaymentSettings extends ListRecords
{
    protected static string $resource = PaymentSettingsResource::class;

    protected function getFooterWidgets(): array
    {
        return [PaymentSettingsHistory::class];
    }
}
