<?php

namespace App\Models;

use App\Models\Concerns\HasAudio;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['calendar_id', 'day', 'title', 'text', 'image_path', 'audio_path'])]
class CalendarDoor extends Model
{
    use HasAudio;

    protected function casts(): array
    {
        return ['day' => 'integer', 'audio_size' => 'integer', 'duration_seconds' => 'integer'];
    }

    /** @return BelongsTo<Calendar, $this> */
    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    /** An emptied rich text editor still sends markup such as <p></p>. */
    protected function text(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => blank(strip_tags((string) $value)) ? null : $value);
    }

    /**
     * The chapter this door's audio was taken from, if any. Doors share the file rather than
     * link to the chapter, so changing or deleting a book never empties a door.
     */
    public function sourceChapter(): ?Chapter
    {
        return $this->audio_path ? Chapter::firstWhere('audio_path', $this->audio_path) : null;
    }

    public function opensAt(): CarbonImmutable
    {
        return CarbonImmutable::create($this->calendar->year, 12, $this->day, 0, 0, 0, config('platform.calendar_timezone'));
    }

    /** The single source of truth for door locking. $now is only passed by the admin preview. */
    public function isOpen(?CarbonInterface $now = null): bool
    {
        return ($now ?? now())->greaterThanOrEqualTo($this->opensAt());
    }

    public function hasContent(): bool
    {
        return filled($this->title) || filled($this->text) || filled($this->image_path) || filled($this->audio_path);
    }
}
