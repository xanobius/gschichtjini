<?php

namespace App\Models;

use App\Notifications\InvitationNotification;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Password;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

// is_admin is only ever submitted through the admin panel, which admins alone can reach.
#[Fillable(['name', 'email', 'password', 'is_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'invited_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** @return Attribute<string, string> */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value): string => strtolower(trim($value)));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_admin;
    }

    /** @return BelongsToMany<Audiobook, $this> */
    public function audiobooks(): BelongsToMany
    {
        return $this->belongsToMany(Audiobook::class)->withTimestamps();
    }

    /** @return HasMany<PlaybackPosition, $this> */
    public function playbackPositions(): HasMany
    {
        return $this->hasMany(PlaybackPosition::class);
    }

    /** Accepting the invitation proves the address, so a verified email means an active account. */
    public function hasAcceptedInvitation(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** Sent right away rather than queued, so that mail errors reach the admin. */
    public function sendInvitation(): void
    {
        $token = Password::broker('invitations')->createToken($this);

        $this->notifyNow(new InvitationNotification($token));

        $this->forceFill(['invited_at' => now()])->save();
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notifyNow(new ResetPasswordNotification($token));
    }
}
