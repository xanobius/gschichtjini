<?php

namespace App\Filament\Resources\Audiobooks\RelationManagers;

use App\Filament\Forms\Components\ChunkedAudioUpload;
use App\Models\Chapter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChaptersRelationManager extends RelationManager
{
    protected static string $relationship = 'chapters';

    protected static bool $isLazy = false;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.chapters');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->label(__('admin.title'))->required()->maxLength(255),
            ChunkedAudioUpload::make('audio_path')->label(__('admin.audio'))->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('admin.chapter'))
            ->pluralModelLabel(__('admin.chapters'))
            ->recordTitleAttribute('title')
            ->reorderable('sort')
            ->paginated(false)
            ->columns([
                TextColumn::make('position')->label('#')->rowIndex(),
                TextColumn::make('title')->label(__('admin.title'))->wrap(),
                TextColumn::make('duration_seconds')->label(__('admin.duration'))->placeholder('–')
                    ->formatStateUsing(fn (int $state): string => gmdate($state >= 3600 ? 'G:i:s' : 'i:s', $state)),
            ])
            ->headerActions([
                CreateAction::make(),
                $this->bulkUploadAction(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    private function bulkUploadAction(): Action
    {
        return Action::make('bulkUpload')
            ->label(__('admin.bulk_upload'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->schema([
                ChunkedAudioUpload::make('files')
                    ->label(__('admin.audio'))
                    ->helperText(__('admin.bulk_upload_help'))
                    ->multiple()
                    ->required(),
            ])
            ->action(function (array $data): void {
                // Natural order: "Kapitel 2" comes before "Kapitel 10".
                $files = collect($data['files'])
                    ->map(fn (array $file): array => [...$file, 'name' => Str::squish(str_replace('_', ' ', (string) ($file['name'] ?? '')))])
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values();

                DB::transaction(function () use ($files): void {
                    $next = (int) $this->getOwnerRecord()->chapters()->max('sort') + 1;

                    $files->each(fn (array $file, int $i): Chapter => $this->getOwnerRecord()->chapters()->create([
                        'title' => Str::limit($file['name'] ?: __('admin.chapter').' '.($next + $i), 250, ''),
                        'sort' => $next + $i,
                        'audio_path' => $file['path'],
                    ]));
                });

                Notification::make()->title(__('admin.chapters_created', ['count' => $files->count()]))->success()->send();
            });
    }
}
