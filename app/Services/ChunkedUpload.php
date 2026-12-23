<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Collects chunks and assembles them, so uploads do not depend on the host's PHP upload limit. */
class ChunkedUpload
{
    public const DIRECTORY = 'chunks';

    public function __construct(private readonly AudioInspector $inspector) {}

    /** The chunk size the host really accepts, with some room for the multipart overhead. */
    public static function chunkBytes(): int
    {
        $limits = array_filter([
            ini_parse_quantity((string) ini_get('upload_max_filesize')),
            ini_parse_quantity((string) ini_get('post_max_size')),
        ]);

        return (int) min(config('platform.upload.chunk_bytes'), ...array_map(fn (int $l): int => (int) ($l * 0.9), $limits));
    }

    /**
     * Stores one chunk. Once all are there, returns the final file. Every call may safely be retried.
     *
     * @return array{path: string, name: string, duration: ?int}|null
     */
    public function store(int $userId, string $uploadId, int $index, int $total, string $name, UploadedFile $chunk): ?array
    {
        $resultKey = "chunked-upload:{$userId}:{$uploadId}";

        if ($done = Cache::get($resultKey)) {
            return $done;
        }

        $disk = Storage::disk('local');
        $directory = self::DIRECTORY."/{$userId}/{$uploadId}";

        $disk->putFileAs($directory, $chunk, (string) $index);

        for ($i = 0; $i < $total; $i++) {
            if (! $disk->exists("{$directory}/{$i}")) {
                return null;
            }
        }

        return Cache::lock("{$resultKey}:lock", 120)->block(60, function () use ($disk, $directory, $total, $name, $resultKey): array {
            if ($done = Cache::get($resultKey)) {
                return $done;
            }

            $result = $this->assemble($disk->path($directory), $total, $name);
            $disk->deleteDirectory($directory);
            Cache::put($resultKey, $result, now()->addHour());

            return $result;
        });
    }

    /** @return array{path: string, name: string, duration: ?int} */
    private function assemble(string $directory, int $total, string $name): array
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $assembled = "{$directory}/assembled";
        $target = fopen($assembled, 'wb');

        for ($i = 0; $i < $total; $i++) {
            $source = fopen("{$directory}/{$i}", 'rb');
            stream_copy_to_stream($source, $target);
            fclose($source);
        }

        fclose($target);

        $info = $this->inspector->inspect($assembled, $extension);

        if ($info === null) {
            Storage::disk('local')->deleteDirectory(Str::after($directory, Storage::disk('local')->path('')));

            throw ValidationException::withMessages(['file' => __('admin.upload.invalid_type')]);
        }

        $path = 'audio/'.Str::random(40).".{$extension}";
        Storage::disk('local')->makeDirectory('audio');
        rename($assembled, Storage::disk('local')->path($path));

        return ['path' => $path, 'name' => pathinfo($name, PATHINFO_FILENAME), 'duration' => $info['duration']];
    }
}
