<?php

namespace App\Filament\Resources\Calendars\Pages;

use App\Filament\Resources\Calendars\CalendarResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCalendar extends CreateRecord
{
    protected static string $resource = CalendarResource::class;

    /** Go on to the doors. */
    protected function getRedirectUrl(): string
    {
        return CalendarResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
