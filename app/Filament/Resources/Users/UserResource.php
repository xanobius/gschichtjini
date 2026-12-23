<?php

namespace App\Filament\Resources\Users;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.user');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->label(__('admin.name'))->required()->maxLength(255),
                TextInput::make('email')->label(__('admin.email'))->email()->required()->maxLength(255)
                    ->mutateStateForValidationUsing(fn (?string $state): string => strtolower(trim((string) $state)))
                    ->unique(ignoreRecord: true),
                Select::make('audiobooks')
                    ->label(__('admin.user_books'))
                    ->relationship('audiobooks', 'title')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),
                Toggle::make('is_admin')
                    ->label(__('admin.is_admin'))
                    ->helperText(__('admin.is_admin_help'))
                    // Nobody can lock themselves out.
                    ->disabled(fn (?User $record): bool => (bool) $record?->is(auth()->user())),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.name'))->description(fn (User $record): string => $record->email)->searchable(['name', 'email'])->sortable(),
                TextColumn::make('audiobooks_count')->label(__('admin.audiobooks'))->counts('audiobooks'),
                TextColumn::make('status')->label(__('admin.status'))->badge()
                    ->state(fn (User $record): string => match (true) {
                        $record->hasAcceptedInvitation() => __('admin.status_active'),
                        $record->invited_at !== null => __('admin.status_invited'),
                        default => __('admin.status_none'),
                    })
                    ->color(fn (User $record): string => match (true) {
                        $record->hasAcceptedInvitation() => 'success',
                        $record->invited_at !== null => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_admin')->label(__('admin.is_admin'))->boolean(),
            ])
            ->recordActions([
                self::inviteAction(),
                EditAction::make(),
                DeleteAction::make()->hidden(fn (User $record): bool => $record->is(auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function inviteAction(): Action
    {
        return Action::make('invite')
            ->label(fn (User $record): string => $record->invited_at ? __('admin.invite_again') : __('admin.invite'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->requiresConfirmation()
            ->hidden(fn (User $record): bool => $record->hasAcceptedInvitation())
            ->action(fn (User $record) => self::invite($record));
    }

    public static function invite(User $user): void
    {
        try {
            $user->sendInvitation();
            Notification::make()->title(__('admin.invite_sent', ['email' => $user->email]))->success()->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title(__('admin.invite_failed'))->body(__('admin.invite_failed_body'))->danger()->persistent()->send();
        }
    }
}
