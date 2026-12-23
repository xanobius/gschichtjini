<?php

namespace App\Filament\Resources\Calendars\RelationManagers;

use App\Filament\Forms\Components\ChunkedAudioUpload;
use App\Filament\Resources\Calendars\CalendarResource;
use App\Models\CalendarDoor;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** The 24 doors are created with the calendar, so they can only be edited here. */
class DoorsRelationManager extends RelationManager
{
    protected static string $relationship = 'doors';

    protected static bool $isLazy = false;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.doors');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->label(__('admin.title'))->maxLength(255),
            ChunkedAudioUpload::make('audio_path')->label(__('admin.audio')),
            RichEditor::make('text')
                ->label(__('admin.text'))
                ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'bulletList', 'orderedList', 'blockquote'], ['undo', 'redo']]),
            CalendarResource::imageUpload('image_path', 1600)->label(__('admin.image')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('admin.door'))
            ->recordTitle(fn (CalendarDoor $record): string => __('admin.door').' '.$record->day)
            ->modifyQueryUsing(fn ($query) => $query->with('calendar'))
            ->paginated(false)
            ->columns([
                TextColumn::make('day')->label(__('admin.day'))->weight('bold'),
                TextColumn::make('title')->label(__('admin.title'))->placeholder('–')->wrap(),
                IconColumn::make('audio_path')->label(__('admin.audio'))->state(fn (CalendarDoor $record): bool => filled($record->audio_path))->boolean(),
                TextColumn::make('duration_seconds')->label(__('admin.duration'))->placeholder('–')->visibleFrom('md')
                    ->formatStateUsing(fn (int $state): string => gmdate($state >= 3600 ? 'G:i:s' : 'i:s', $state)),
                IconColumn::make('text')->label(__('admin.text'))->state(fn (CalendarDoor $record): bool => filled($record->text))->boolean()->visibleFrom('md'),
                IconColumn::make('image_path')->label(__('admin.image'))->state(fn (CalendarDoor $record): bool => filled($record->image_path))->boolean()->visibleFrom('md'),
            ])
            ->recordActions([EditAction::make()->slideOver()]);
    }
}
