<?php

namespace App\Filament\Resources\Calendars;

use App\Enums\CalendarFont;
use App\Enums\CalendarTheme;
use App\Enums\DoorStyle;
use App\Models\Calendar;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CalendarResource extends Resource
{
    protected static ?string $model = Calendar::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.calendar');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.calendars');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.general'))->columns(2)->schema([
                TextInput::make('title')->label(__('admin.title'))->required()->maxLength(255)->columnSpanFull(),
                self::subdomainInput()->suffix('.'.config('platform.domain')),
                self::yearInput(),
                Toggle::make('published')->label(__('admin.published')),
            ]),
            Section::make(__('admin.design'))->columns(2)->schema([
                Select::make('theme')
                    ->label(__('admin.theme'))
                    ->helperText(__('admin.theme_help'))
                    ->options(CalendarTheme::class)
                    ->default(CalendarTheme::Classic)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(function (CalendarTheme|string|null $state, Set $set): void {
                        $theme = $state instanceof CalendarTheme ? $state : CalendarTheme::tryFrom((string) $state);

                        foreach ($theme?->defaults() ?? [] as $key => $value) {
                            if ($key !== 'intro') {
                                $set("settings.{$key}", $value);
                            }
                        }
                    }),
                Select::make('settings.font')->label(__('admin.font'))->options(CalendarFont::class)
                    ->default(CalendarTheme::Classic->defaults()['font'])->required()->selectablePlaceholder(false),
                ...array_map(
                    fn (string $key) => ColorPicker::make("settings.{$key}")
                        ->label(__("admin.color_{$key}"))
                        ->default(CalendarTheme::Classic->defaults()[$key])
                        ->regex('/^#[0-9a-fA-F]{6}$/')
                        ->required(),
                    ['background', 'door', 'accent', 'text'],
                ),
                Select::make('settings.door_style')->label(__('admin.door_style'))->options(DoorStyle::class)
                    ->default(CalendarTheme::Classic->defaults()['door_style'])->required()->selectablePlaceholder(false),
                Toggle::make('settings.shuffle')->label(__('admin.shuffle'))->default(true)->inline(false),
                Textarea::make('settings.intro')->label(__('admin.intro'))->rows(3)->maxLength(500)->columnSpanFull(),
                self::imageUpload('background_path', 1920)->label(__('admin.background_image'))->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'doors as filled_doors_count' => fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->whereNotNull('audio_path')->orWhereNotNull('text')->orWhereNotNull('image_path')),
            ]))
            ->defaultSort('year', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('admin.title'))->searchable()->sortable(),
                TextColumn::make('subdomain')->label(__('admin.subdomain'))->searchable()->sortable(),
                TextColumn::make('year')->label(__('admin.year'))->sortable(),
                TextColumn::make('filled_doors_count')->label(__('admin.filled_doors'))->suffix(' / '.Calendar::DAYS),
                IconColumn::make('published')->label(__('admin.published'))->boolean(),
            ])
            ->recordActions([
                self::previewAction(),
                EditAction::make(),
                self::duplicateAction(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\DoorsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCalendars::route('/'),
            'create' => Pages\CreateCalendar::route('/create'),
            'edit' => Pages\EditCalendar::route('/{record}/edit'),
        ];
    }

    public static function previewAction(): Action
    {
        return Action::make('preview')
            ->label(__('admin.preview'))
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->url(fn (Calendar $record): string => route('calendar.preview', $record), shouldOpenInNewTab: true);
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label(__('admin.duplicate'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('gray')
            ->fillForm(fn (Calendar $record): array => ['subdomain' => $record->subdomain, 'year' => $record->year + 1])
            ->schema([self::subdomainInput(), self::yearInput()])
            ->action(function (Calendar $record, array $data): void {
                $record->duplicate($data['subdomain'], (int) $data['year']);
                Notification::make()->title(__('admin.duplicated'))->success()->send();
            });
    }

    /** Images are scaled down in the browser before the upload, so the host never processes huge photos. */
    public static function imageUpload(string $name, int $width): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->disk('local')
            ->visibility('private')
            ->directory('calendar-images')
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth((string) $width)
            ->automaticallyResizeImagesToHeight((string) $width)
            ->automaticallyUpscaleImagesWhenResizing(false)
            ->maxSize(10240);
    }

    private static function subdomainInput(): TextInput
    {
        return TextInput::make('subdomain')
            ->label(__('admin.subdomain'))
            ->helperText(__('admin.subdomain_help'))
            ->required()
            ->maxLength(63)
            ->rules([
                fn (Get $get, ?Calendar $record, string $operation): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record, $operation): void {
                    if (preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', (string) $value) !== 1) {
                        $fail(__('admin.subdomain_invalid'));
                    } elseif (in_array($value, config('platform.reserved_subdomains'), true)) {
                        $fail(__('admin.subdomain_reserved'));
                    } elseif (Calendar::where('subdomain', $value)
                        ->where('year', (int) $get('year'))
                        // When duplicating, the source calendar itself is a conflict too.
                        ->when($operation === 'edit' && $record, fn (Builder $q) => $q->whereKeyNot($record->getKey()))
                        ->exists()) {
                        $fail(__('admin.subdomain_taken'));
                    }
                },
            ]);
    }

    private static function yearInput(): TextInput
    {
        return TextInput::make('year')
            ->label(__('admin.year'))
            ->helperText(__('admin.year_help'))
            ->integer()
            ->minValue(2020)
            ->maxValue(2100)
            ->default(fn (): int => (int) now()->year)
            ->required();
    }
}
