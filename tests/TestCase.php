<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->withoutVite();
    }

    protected function storeAudio(string $extension = 'mp3'): string
    {
        $path = 'audio/'.Str::random(40).".{$extension}";
        Storage::disk('local')->put($path, file_get_contents(base_path("tests/Fixtures/tone.{$extension}")));

        return $path;
    }
}
