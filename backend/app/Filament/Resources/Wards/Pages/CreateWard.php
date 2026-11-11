<?php

namespace App\Filament\Resources\Wards\Pages;

use App\Filament\Resources\Wards\WardResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Log;

class CreateWard extends CreateRecord
{
    protected static string $resource = WardResource::class;

    protected function afterCreate(): void
    {
        Log::channel('admin')->info('Tạo phường/xã', [
            'admin_id' => auth()->id(),
            'ward_id' => $this->record->getKey(),
            'province_id' => $this->record->tinh_thanh_id,
        ]);
    }
}
