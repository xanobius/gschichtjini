<?php

namespace App\Http\Controllers;

use App\Services\AudioInspector;
use App\Services\AudioResponse;
use App\Services\ChunkedUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminAudioController extends Controller
{
    public function store(Request $request, ChunkedUpload $uploads): JsonResponse
    {
        $maxChunks = (int) ceil(config('platform.upload.max_bytes') / ChunkedUpload::chunkBytes());

        $data = $request->validate([
            'upload_id' => 'required|uuid',
            'index' => 'required|integer|min:0|lt:total',
            'total' => "required|integer|min:1|max:{$maxChunks}",
            'name' => ['required', 'string', 'max:255', 'regex:/\.('.implode('|', AudioInspector::EXTENSIONS).')$/i'],
            'chunk' => 'required|file',
        ], ['name.regex' => __('admin.upload.invalid_type')]);

        $file = $uploads->store(
            $request->user()->id,
            $data['upload_id'],
            (int) $data['index'],
            (int) $data['total'],
            $data['name'],
            $request->file('chunk'),
        );

        return response()->json(['file' => $file]);
    }

    /** Lets the admin listen to a file before the form is saved. */
    public function show(Request $request, AudioInspector $inspector, AudioResponse $audio): BinaryFileResponse
    {
        $path = $request->query('path');
        abort_unless(is_string($path) && $inspector->isValidPath($path), 404);

        return $audio->make($request, $path, $inspector->inspectStored($path)['mime'] ?? null);
    }
}
