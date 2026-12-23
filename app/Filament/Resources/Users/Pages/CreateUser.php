<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** Nobody knows this password. The user sets their own through the invitation. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'password' => Str::password(40)];
    }

    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->getRecord();

        UserResource::invite($user);
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl('index');
    }
}
