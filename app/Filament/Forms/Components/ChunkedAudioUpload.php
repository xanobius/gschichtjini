<?php

namespace App\Filament\Forms\Components;

use App\Rules\StoredAudio;
use App\Services\AudioInspector;
use App\Services\ChunkedUpload;
use Filament\Forms\Components\Field;

/**
 * Uploads audio in chunks (see resources/js/admin.js).
 * State: the stored path, or with multiple() a list of ['path' => ..., 'name' => ...].
 */
class ChunkedAudioUpload extends Field
{
    protected string $view = 'filament.forms.chunked-audio-upload';

    protected bool $isMultiple = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule(new StoredAudio, fn (self $component): bool => filled($component->getState()));
    }

    public function multiple(bool $condition = true): static
    {
        $this->isMultiple = $condition;

        return $condition ? $this->default([]) : $this;
    }

    public function isMultiple(): bool
    {
        return $this->isMultiple;
    }

    /** @return array<string, mixed> */
    public function getUploadConfig(): array
    {
        $maxBytes = config('platform.upload.max_bytes');

        return [
            'multiple' => $this->isMultiple,
            'disabled' => $this->isDisabled(),
            'chunkBytes' => ChunkedUpload::chunkBytes(),
            'maxBytes' => $maxBytes,
            'uploadUrl' => route('admin.audio.chunks', absolute: false),
            'listenUrl' => route('admin.audio.show', absolute: false),
            'csrf' => csrf_token(),
            'messages' => [
                'uploading' => __('admin.upload.uploading'),
                'failed' => __('admin.upload.failed'),
                'tooLarge' => __('admin.upload.too_large', ['mb' => intdiv($maxBytes, 1024 * 1024)]),
            ],
        ];
    }

    public function getAccept(): string
    {
        return implode(',', array_map(fn (string $e): string => ".{$e}", AudioInspector::EXTENSIONS));
    }
}
