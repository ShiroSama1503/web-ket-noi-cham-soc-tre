<?php

namespace App\Filament\Resources\ApplicationUsers\Pages;

use App\Enums\VaiTro;
use App\Filament\Resources\ApplicationUsers\ApplicationUserResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListApplicationUsers extends ListRecords
{
    protected static string $resource = ApplicationUserResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'tat_ca' => Tab::make('Tất cả'),
            'phu_huynh' => Tab::make('Phụ huynh')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('vai_tro', VaiTro::PHU_HUYNH->value)),
            'nguoi_giu_tre' => Tab::make('Người giữ trẻ')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('vai_tro', VaiTro::NGUOI_GIU_TRE->value)),
        ];
    }
}
