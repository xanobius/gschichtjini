<?php

namespace App\Http\Controllers;

use App\Models\Audiobook;
use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $books = Audiobook::visibleTo($user)
            ->withCount('chapters')
            ->withSum('chapters', 'duration_seconds')
            ->orderBy('title')
            ->get();

        $current = $user->playbackPositions()
            ->whereNull('completed_at')
            ->whereIn('audiobook_id', $books->modelKeys())
            ->with(['chapter', 'audiobook'])
            ->latest('updated_at')
            ->first();

        return view('library.index', ['books' => $books, 'current' => $current]);
    }

    public function show(Request $request, Audiobook $audiobook): View
    {
        $chapters = $audiobook->chapters()->whereNotNull('audio_path')->get();
        $position = $request->user()->playbackPositions()->where('audiobook_id', $audiobook->id)->first();

        return view('library.show', [
            'book' => $audiobook,
            'chapters' => $chapters,
            'player' => [
                'slug' => $audiobook->slug,
                'title' => $audiobook->title,
                'author' => $audiobook->author,
                'cover' => $audiobook->cover_path ? route('books.cover', $audiobook) : null,
                'url' => route('books.show', $audiobook),
                'positionUrl' => route('books.position', $audiobook),
                'position' => $position?->toPlayer(),
                'chapters' => $chapters->map(fn (Chapter $chapter): array => [
                    'id' => $chapter->id,
                    'title' => $chapter->title,
                    'duration' => $chapter->duration_seconds,
                    'mime' => $chapter->audio_mime,
                    'src' => route('chapters.audio', $chapter),
                ])->all(),
            ],
        ]);
    }

    public function cover(Audiobook $audiobook): BinaryFileResponse
    {
        abort_unless($audiobook->cover_path && Storage::disk('local')->exists($audiobook->cover_path), 404);

        return response()->file(Storage::disk('local')->path($audiobook->cover_path), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
