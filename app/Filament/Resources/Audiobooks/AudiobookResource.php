<?php

namespace App\Filament\Resources\Audiobooks;

use App\Models\Audiobook;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class AudiobookResource extends Resource
{
    protected static ?string $model = Audiobook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.audiobook');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.audiobooks');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.general'))->columns(2)->schema([
                TextInput::make('title')
                    ->label(__('admin.title'))
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create'
                        ? $set('slug', Str::slug((string) $state, language: 'de'))
                        : null),
                TextInput::make('slug')->label(__('admin.slug'))->required()->alphaDash()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('author')->label(__('admin.author'))->maxLength(255),
                TextInput::make('narrator')->label(__('admin.narrator'))->maxLength(255),
                Textarea::make('description')->label(__('admin.description'))->rows(5)->maxLength(5000)->columnSpanFull(),
                FileUpload::make('cover_path')
                    ->label(__('admin.cover'))
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('local')
                    ->visibility('private')
                    ->directory('covers')
                    ->imageEditor()
                    ->imageAspectRatio('1:1')
                    ->automaticallyCropImagesToAspectRatio()
                    ->automaticallyResizeImagesMode('cover')
                    ->automaticallyResizeImagesToWidth('1000')
                    ->automaticallyResizeImagesToHeight('1000')
                    ->maxSize(10240)
                    ->columnSpanFull(),
                Toggle::make('published')->label(__('admin.published')),
            ]),
            Section::make(__('admin.access'))->schema([
                Select::make('users')
                    ->label(__('admin.users'))
                    ->helperText(__('admin.access_help'))
                    ->relationship('users', 'name')
                    ->multiple()
                    ->searchable(['name', 'email'])
                    ->preload(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                ImageColumn::make('cover_path')->label('')->disk('local')->visibility('private')->square(),
                TextColumn::make('title')->label(__('admin.title'))->description(fn (Audiobook $record): ?string => $record->author)->searchable(['title', 'author'])->sortable(),
                TextColumn::make('chapters_count')->label(__('admin.chapters'))->counts('chapters'),
                TextColumn::make('users_count')->label(__('admin.users'))->counts('users'),
                IconColumn::make('published')->label(__('admin.published'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\ChaptersRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAudiobooks::route('/'),
            'create' => Pages\CreateAudiobook::route('/create'),
            'edit' => Pages\EditAudiobook::route('/{record}/edit'),
        ];
    }
}
