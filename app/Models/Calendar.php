<?php

namespace App\Models;

use App\Enums\CalendarFont;
use App\Enums\CalendarTheme;
use Database\Factories\CalendarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Fillable(['title', 'subdomain', 'year', 'theme', 'settings', 'background_path', 'published'])]
class Calendar extends Model
{
    /** @use HasFactory<CalendarFactory> */
    use HasFactory;

    public const DAYS = 24;

    protected function casts(): array
    {
        return [
            'theme' => CalendarTheme::class,
            'settings' => 'array',
            'year' => 'integer',
            'published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Store the full design, so the edit form always has every value.
        static::creating(function (self $calendar): void {
            $calendar->theme ??= CalendarTheme::Classic;
            $calendar->settings = array_merge($calendar->theme->defaults(), $calendar->settings ?? []);
        });

        static::created(function (self $calendar): void {
            $calendar->doors()->createMany(
                array_map(fn (int $day): array => ['day' => $day], range(1, self::DAYS)),
            );
        });
    }

    /** @return HasMany<CalendarDoor, $this> */
    public function doors(): HasMany
    {
        return $this->hasMany(CalendarDoor::class)->orderBy('day');
    }

    /** The published calendar with the highest year wins, so a subdomain can be reused every year. */
    public static function forSubdomain(string $subdomain): ?self
    {
        if (in_array(strtolower($subdomain), config('platform.reserved_subdomains'), true)) {
            return null;
        }

        return self::where('subdomain', strtolower($subdomain))
            ->where('published', true)
            ->orderByDesc('year')
            ->first();
    }

    public function publicUrl(): string
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return "{$scheme}://{$this->subdomain}.".config('platform.domain');
    }

    public function setting(string $key): mixed
    {
        return $this->settings[$key] ?? $this->theme->defaults()[$key] ?? null;
    }

    public function cssVariables(): string
    {
        $vars = collect(['background', 'door', 'accent', 'text'])
            ->mapWithKeys(fn (string $key): array => [$key => $this->color($key)])
            ->put('font', (CalendarFont::tryFrom((string) $this->setting('font')) ?? CalendarFont::Fraunces)->family());

        return $vars->map(fn (string $value, string $key): string => "--{$key}: {$value}")->implode('; ');
    }

    /** Only plain hex colours reach the style attribute. */
    public function color(string $key): string
    {
        $value = (string) $this->setting($key);

        return preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : $this->theme->defaults()[$key];
    }

    /**
     * Doors in display order. The shuffle is seeded so doors never move between visits.
     *
     * @return Collection<int, CalendarDoor>
     */
    public function doorsInOrder(): Collection
    {
        $doors = $this->doors->each->setRelation('calendar', $this);

        return $this->setting('shuffle')
            ? $doors->sortBy(fn (CalendarDoor $door): string => md5("{$this->id}-{$door->day}"))->values()
            : $doors->values();
    }

    public function isEmpty(): bool
    {
        return $this->doors()->get()->every(fn (CalendarDoor $door): bool => ! $door->hasContent());
    }

    /**
     * Puts the first 24 chapters behind doors 1 to 24. Only for empty calendars, nothing is overwritten.
     *
     * @return int number of filled doors
     */
    public function fillFromAudiobook(Audiobook $audiobook): int
    {
        return DB::transaction(function () use ($audiobook): int {
            if (! $this->isEmpty()) {
                return 0;
            }

            $doors = $this->doors()->get();
            $chapters = $audiobook->chapters()->whereNotNull('audio_path')->limit(self::DAYS)->get();

            $chapters->each(fn (Chapter $chapter, int $i) => $doors[$i]->update([
                'title' => $chapter->title,
                'audio_path' => $chapter->audio_path,
            ]));

            return $chapters->count();
        });
    }

    /** Copies design and door contents into another year or subdomain, unpublished. Files are shared. */
    public function duplicate(string $subdomain, int $year): self
    {
        return DB::transaction(function () use ($subdomain, $year): self {
            $copy = self::create([
                ...$this->only(['title', 'theme', 'settings', 'background_path']),
                'subdomain' => $subdomain,
                'year' => $year,
                'published' => false,
            ]);

            $source = $this->doors()->get()->keyBy('day');
            $copy->doors()->get()->each(fn (CalendarDoor $door) => $door->update(
                $source[$door->day]->only(['title', 'text', 'image_path', 'audio_path']),
            ));

            return $copy;
        });
    }
}
