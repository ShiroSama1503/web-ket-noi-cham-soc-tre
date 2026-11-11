<?php

namespace App\Filament\Resources\Wards\Pages;

use App\Filament\Resources\Wards\WardResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditWard extends EditRecord
{
    protected static string $resource = WardResource::class;

    protected function afterSave(): void
    {
        Log::channel('admin')->info('Cập nhật phường/xã', [
            'admin_id' => auth()->id(),
            'ward_id' => $this->record->getKey(),
            'province_id' => $this->record->tinh_thanh_id,
            'active' => $this->record->dang_hoat_dong,
        ]);
    }
}
