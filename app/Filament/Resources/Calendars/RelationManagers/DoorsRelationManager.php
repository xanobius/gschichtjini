<?php

namespace App\Filament\Resources\Calendars\RelationManagers;

use App\Filament\Forms\Components\ChunkedAudioUpload;
use App\Filament\Resources\Calendars\CalendarResource;
use App\Models\Audiobook;
use App\Models\Calendar;
use App\Models\CalendarDoor;
use App\Models\Chapter;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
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
            Fieldset::make(__('admin.from_book'))->columns(2)->schema([
                Select::make('source_book')
                    ->label(__('admin.audiobook'))
                    ->options(fn (): array => Audiobook::orderBy('title')->pluck('title', 'id')->all())
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    // Without a chapter yet, suggest the book used for the other doors.
                    ->afterStateHydrated(fn (Select $component, ?CalendarDoor $record) => $component->state(
                        $record?->sourceChapter()?->audiobook_id ?? $this->lastUsedBookId(),
                    ))
                    ->afterStateUpdated(fn (Set $set) => $set('source_chapter', null)),
                Select::make('source_chapter')
                    ->label(__('admin.chapter'))
                    ->options(fn (Get $get): array => Chapter::where('audiobook_id', $get('source_book'))
                        ->whereNotNull('audio_path')
                        ->orderBy('sort')->orderBy('id')
                        ->pluck('title', 'id')->all())
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    ->disabled(fn (Get $get): bool => blank($get('source_book')))
                    ->afterStateHydrated(fn (Select $component, ?CalendarDoor $record) => $component->state($record?->sourceChapter()?->id))
                    ->afterStateUpdated(function (mixed $state, mixed $old, Get $get, Set $set): void {
                        if (! $chapter = Chapter::find($state)) {
                            return;
                        }

                        $set('audio_path', $chapter->audio_path);

                        // Keep a title the admin wrote, replace an empty one or that of the previous chapter.
                        if (blank($get('title')) || $get('title') === Chapter::find($old)?->title) {
                            $set('title', $chapter->title);
                        }
                    }),
            ]),
            ChunkedAudioUpload::make('audio_path')
                ->label(__('admin.audio'))
                ->live()
                // An own upload, or removing the audio, ends the connection to the chapter.
                ->afterStateUpdated(fn (Set $set) => $set('source_chapter', null)),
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
            ->headerActions([$this->fillFromBookAction()])
            ->recordActions([EditAction::make()->slideOver()]);
    }

    private function fillFromBookAction(): Action
    {
        return Action::make('fillFromBook')
            ->label(__('admin.fill_from_book'))
            ->icon(Heroicon::OutlinedBookOpen)
            ->visible(fn (): bool => $this->calendar()->isEmpty())
            ->schema([
                Select::make('audiobook_id')
                    ->label(__('admin.audiobook'))
                    ->helperText(__('admin.fill_from_book_help'))
                    ->options(fn (): array => Audiobook::whereHas('chapters', fn (Builder $q) => $q->whereNotNull('audio_path'))
                        ->withCount(['chapters' => fn (Builder $q) => $q->whereNotNull('audio_path')])
                        ->orderBy('title')->get()
                        ->mapWithKeys(fn (Audiobook $book): array => [$book->id => "{$book->title} ({$book->chapters_count} ".__('admin.chapters').')'])
                        ->all())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $data): void {
                $filled = $this->calendar()->fillFromAudiobook(Audiobook::findOrFail($data['audiobook_id']));

                Notification::make()
                    ->title(__('admin.doors_filled', ['count' => $filled, 'total' => Calendar::DAYS]))
                    ->status($filled === Calendar::DAYS ? 'success' : 'warning')
                    ->send();
            });
    }

    private function calendar(): Calendar
    {
        /** @var Calendar */
        return $this->getOwnerRecord();
    }

    private function lastUsedBookId(): ?int
    {
        return Chapter::whereIn('audio_path', $this->calendar()->doors()->reorder()->whereNotNull('audio_path')->select('audio_path'))
            ->value('audiobook_id');
    }
}
