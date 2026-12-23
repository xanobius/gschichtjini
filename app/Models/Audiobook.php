<?php

namespace App\Models;

use Database\Factories\AudiobookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'slug', 'author', 'narrator', 'description', 'cover_path', 'published'])]
class Audiobook extends Model
{
    /** @use HasFactory<AudiobookFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    /** @return HasMany<Chapter, $this> */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('sort')->orderBy('id');
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /** @return HasMany<PlaybackPosition, $this> */
    public function playbackPositions(): HasMany
    {
        return $this->hasMany(PlaybackPosition::class);
    }

    /** Same rule as AudiobookPolicy::view, as a query. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->is_admin) {
            return;
        }

        $query->where('published', true)->whereHas('users', fn (Builder $q) => $q->whereKey($user->getKey()));
    }
}
