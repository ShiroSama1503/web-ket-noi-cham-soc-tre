<?php

namespace App\Filament\Resources\Provinces\Pages;

use App\Filament\Resources\Provinces\ProvinceResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditProvince extends EditRecord
{
    protected static string $resource = ProvinceResource::class;

    protected function afterSave(): void
    {
        Log::channel('admin')->info('Cập nhật tỉnh/thành phố', [
            'admin_id' => auth()->id(),
            'province_id' => $this->record->getKey(),
            'active' => $this->record->dang_hoat_dong,
        ]);
    }
}
