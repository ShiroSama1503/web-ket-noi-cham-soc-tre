<?php

namespace App\Filament\Resources\ApplicationUsers\Pages;

use App\Filament\Resources\ApplicationUsers\ApplicationUserResource;
use Filament\Resources\Pages\EditRecord;

class EditApplicationUser extends EditRecord
{
    protected static string $resource = ApplicationUserResource::class;
}
