<?php

namespace App\Models;

use App\Models\Concerns\HasAudio;
use Database\Factories\ChapterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['audiobook_id', 'title', 'sort', 'audio_path'])]
class Chapter extends Model
{
    /** @use HasFactory<ChapterFactory> */
    use HasAudio, HasFactory;

    protected function casts(): array
    {
        return ['sort' => 'integer', 'audio_size' => 'integer', 'duration_seconds' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $chapter): void {
            $chapter->sort ??= (int) self::where('audiobook_id', $chapter->audiobook_id)->max('sort') + 1;
        });
    }

    /** @return BelongsTo<Audiobook, $this> */
    public function audiobook(): BelongsTo
    {
        return $this->belongsTo(Audiobook::class);
    }
}
