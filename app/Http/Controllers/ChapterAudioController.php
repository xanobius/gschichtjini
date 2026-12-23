<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Services\AudioResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChapterAudioController extends Controller
{
    public function __invoke(Request $request, Chapter $chapter, AudioResponse $audio): BinaryFileResponse
    {
        $chapter->load('audiobook');
        Gate::authorize('view', $chapter->audiobook);

        return $audio->make($request, $chapter->audio_path, $chapter->audio_mime);
    }
}
