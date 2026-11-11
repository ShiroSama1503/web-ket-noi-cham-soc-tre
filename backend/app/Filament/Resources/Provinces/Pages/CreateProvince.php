<?php

namespace App\Filament\Resources\Provinces\Pages;

use App\Filament\Resources\Provinces\ProvinceResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Log;

class CreateProvince extends CreateRecord
{
    protected static string $resource = ProvinceResource::class;

    protected function afterCreate(): void
    {
        Log::channel('admin')->info('Tạo tỉnh/thành phố', [
            'admin_id' => auth()->id(),
            'province_id' => $this->record->getKey(),
        ]);
    }
}
