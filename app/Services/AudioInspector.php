<?php

namespace App\Services;

use getID3;
use Illuminate\Support\Facades\Storage;

/** Reads audio metadata in pure PHP (no ffmpeg on shared hosting). */
class AudioInspector
{
    public const EXTENSIONS = ['mp3', 'm4a', 'm4b', 'aac', 'ogg', 'oga'];

    public const PATH_PATTERN = '#^audio/[A-Za-z0-9]{40}\.(mp3|m4a|m4b|aac|ogg|oga)$#';

    private const MIMES = ['mp3' => 'audio/mpeg', 'mp4' => 'audio/mp4', 'aac' => 'audio/aac', 'ogg' => 'audio/ogg'];

    private const FORMATS = ['mp3' => ['mp3'], 'm4a' => ['mp4'], 'm4b' => ['mp4'], 'aac' => ['aac'], 'ogg' => ['ogg'], 'oga' => ['ogg']];

    /** @return array{mime: string, size: int, duration: ?int}|null null when this is not supported audio */
    public function inspect(string $absolutePath, string $extension): ?array
    {
        $info = (new getID3)->analyze($absolutePath);
        $format = $info['fileformat'] ?? null;

        if (! in_array($format, self::FORMATS[strtolower($extension)] ?? [], true) || empty($info['audio']['dataformat'])) {
            return null;
        }

        // Ogg is only a container. Opus, Speex or FLAC inside it have different browser support.
        if ($format === 'ogg' && $info['audio']['dataformat'] !== 'vorbis') {
            return null;
        }

        return [
            'mime' => self::MIMES[$format],
            'size' => (int) filesize($absolutePath),
            'duration' => isset($info['playtime_seconds']) ? (int) round($info['playtime_seconds']) : null,
        ];
    }

    /** @return array{mime: string, size: int, duration: ?int}|null */
    public function inspectStored(string $path): ?array
    {
        $disk = Storage::disk('local');

        return $this->isValidPath($path)
            ? $this->inspect($disk->path($path), pathinfo($path, PATHINFO_EXTENSION))
            : null;
    }

    public function isValidPath(?string $path): bool
    {
        return is_string($path)
            && preg_match(self::PATH_PATTERN, $path) === 1
            && Storage::disk('local')->exists($path);
    }
}
