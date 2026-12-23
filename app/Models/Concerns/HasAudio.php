<?php

namespace App\Models\Concerns;

use App\Services\AudioInspector;

/** Keeps mime, size and duration in step with audio_path. */
trait HasAudio
{
    protected static function bootHasAudio(): void
    {
        static::saving(function (self $model): void {
            if (! $model->isDirty('audio_path')) {
                return;
            }

            $info = $model->audio_path ? app(AudioInspector::class)->inspectStored($model->audio_path) : null;

            $model->audio_mime = $info['mime'] ?? null;
            $model->audio_size = $info['size'] ?? null;
            $model->duration_seconds = $info['duration'] ?? null;
        });
    }
}
