<?php

namespace App\Http\Controllers;

use App\Models\Audiobook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PlaybackPositionController extends Controller
{
    public function show(Request $request, Audiobook $audiobook): JsonResponse
    {
        $position = $request->user()->playbackPositions()->where('audiobook_id', $audiobook->id)->first();

        return response()->json(['position' => $position?->toPlayer()])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Audiobook $audiobook): Response
    {
        $data = $request->validate([
            'chapter_id' => ['required', 'integer', Rule::exists('chapters', 'id')->where('audiobook_id', $audiobook->id)],
            'seconds' => 'required|integer|min:0|max:1000000',
            'completed' => 'boolean',
        ]);

        $request->user()->playbackPositions()->updateOrCreate(['audiobook_id' => $audiobook->id], [
            'chapter_id' => $data['chapter_id'],
            'position_seconds' => $data['seconds'],
            'completed_at' => ($data['completed'] ?? false) ? now() : null,
        ]);

        return response()->noContent();
    }
}
