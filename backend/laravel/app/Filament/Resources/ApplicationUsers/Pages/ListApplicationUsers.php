<?php

namespace App\Filament\Resources\ApplicationUsers\Pages;

use App\Filament\Resources\ApplicationUsers\ApplicationUserResource;
use Filament\Resources\Pages\ListRecords;

class ListApplicationUsers extends ListRecords
{
    protected static string $resource = ApplicationUserResource::class;
}
