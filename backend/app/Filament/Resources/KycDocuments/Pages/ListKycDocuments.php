<?php

namespace App\Filament\Resources\KycDocuments\Pages;

use App\Filament\Resources\KycDocuments\KycDocumentResource;
use Filament\Resources\Pages\ListRecords;

class ListKycDocuments extends ListRecords
{
    protected static string $resource = KycDocumentResource::class;
}
