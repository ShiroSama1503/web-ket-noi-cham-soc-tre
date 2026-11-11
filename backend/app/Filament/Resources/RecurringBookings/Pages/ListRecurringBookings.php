<?php

namespace App\Filament\Resources\RecurringBookings\Pages;

use App\Filament\Resources\RecurringBookings\RecurringBookingResource;
use Filament\Resources\Pages\ListRecords;

class ListRecurringBookings extends ListRecords
{
    protected static string $resource = RecurringBookingResource::class;
}
