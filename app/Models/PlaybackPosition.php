<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'audiobook_id', 'chapter_id', 'position_seconds', 'completed_at'])]
class PlaybackPosition extends Model
{
    protected function casts(): array
    {
        return ['position_seconds' => 'integer', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<Chapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /** @return BelongsTo<Audiobook, $this> */
    public function audiobook(): BelongsTo
    {
        return $this->belongsTo(Audiobook::class);
    }

    /** @return array{chapter_id: int, seconds: int, completed: bool} */
    public function toPlayer(): array
    {
        return [
            'chapter_id' => $this->chapter_id,
            'seconds' => $this->position_seconds,
            'completed' => $this->completed_at !== null,
        ];
    }
}
