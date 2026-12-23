<?php

namespace App\Jobs;

use App\Models\Audiobook;
use App\Models\Calendar;
use App\Models\CalendarDoor;
use App\Models\Chapter;
use App\Services\ChunkedUpload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/** Deletes abandoned upload chunks and files nothing refers to. A day of grace protects unsaved forms. */
class PruneOrphanedFiles implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subDay()->getTimestamp();

        $sources = [
            'audio' => [[Chapter::class, 'audio_path'], [CalendarDoor::class, 'audio_path']],
            'covers' => [[Audiobook::class, 'cover_path']],
            'calendar-images' => [[Calendar::class, 'background_path'], [CalendarDoor::class, 'image_path']],
        ];

        foreach ($sources as $directory => $columns) {
            $used = collect($columns)
                ->flatMap(fn (array $source) => $source[0]::query()->whereNotNull($source[1])->pluck($source[1]))
                ->flip();

            foreach ($disk->files($directory) as $file) {
                if (! $used->has($file) && $disk->lastModified($file) < $cutoff) {
                    $disk->delete($file);
                }
            }
        }

        foreach ($disk->allFiles(ChunkedUpload::DIRECTORY) as $file) {
            if ($disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
            }
        }
    }
}
