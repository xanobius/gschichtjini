<?php

namespace App\Filament\Resources\Calendars\Pages;

use App\Filament\Resources\Calendars\CalendarResource;
use App\Models\Calendar;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCalendar extends EditRecord
{
    protected static string $resource = CalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CalendarResource::previewAction(),
            Action::make('open')
                ->label(__('admin.open_public'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->visible(fn (Calendar $record): bool => $record->published)
                ->url(fn (Calendar $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }
}
