<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Streams private audio with range support. Callers must authorise the request first. */
class AudioResponse
{
    public function make(Request $request, ?string $path, ?string $mime): BinaryFileResponse
    {
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        // Never honour a client-supplied header here, only our own configuration.
        $request->headers->remove('X-Sendfile-Type');

        if (config('platform.x_sendfile')) {
            BinaryFileResponse::trustXSendfileTypeHeader();
            $request->headers->set('X-Sendfile-Type', 'X-Sendfile');
        }

        // Slow phones can take longer than the host's default time limit.
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $response = new BinaryFileResponse($disk->path($path), 200, [
            'Content-Type' => $mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], public: false);

        // Re-check access on every request. File names are random, so the name identifies the content.
        $response->setEtag(md5($path));
        $response->headers->set('Cache-Control', 'private, no-cache');

        return $response;
    }
}
