<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Calendar;
use App\Models\CalendarDoor;
use App\Services\AudioResponse;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Shared by the public calendar and the admin preview, which only differ in calendar lookup, clock and URLs. */
trait ServesCalendar
{
    /** @param Closure(string): string $url builds a URL for a path inside this calendar */
    protected function page(Calendar $calendar, CarbonInterface $now, Closure $url, ?CarbonInterface $previewDate = null): Response
    {
        $calendar->load('doors');

        return response()
            ->view('calendar.themes.'.$calendar->theme->value, [
                'calendar' => $calendar,
                // Locked doors get no URL and no content, only their number and opening date.
                'doors' => $calendar->doorsInOrder()->map(fn (CalendarDoor $door): array => [
                    'day' => $door->day,
                    'open' => $door->isOpen($now),
                    'url' => $door->isOpen($now) ? $url("door/{$door->day}") : null,
                    'opens' => $door->opensAt()->locale(app()->getLocale())->isoFormat('D. MMMM YYYY'),
                ]),
                'background' => $calendar->background_path
                    ? $url('background').(str_contains($url('background'), '?') ? '&' : '?').'v='.substr(md5($calendar->background_path), 0, 8)
                    : null,
                'previewDate' => $previewDate,
            ])
            ->header('Cache-Control', 'private, no-cache');
    }

    protected function doorContent(Calendar $calendar, int $day, CarbonInterface $now, Closure $url): Response
    {
        $door = $this->openDoor($calendar, $day, $now);

        return response()
            ->view('calendar.partials.door', [
                'door' => $door,
                'image' => $door->image_path ? $url("door/{$day}/image") : null,
                'audio' => $door->audio_path ? $url("door/{$day}/audio") : null,
            ])
            ->header('Cache-Control', 'private, no-cache');
    }

    protected function doorImage(Calendar $calendar, int $day, CarbonInterface $now): BinaryFileResponse
    {
        return $this->imageFile($this->openDoor($calendar, $day, $now)->image_path, 'private, max-age=3600');
    }

    protected function doorAudio(Request $request, Calendar $calendar, int $day, CarbonInterface $now): BinaryFileResponse
    {
        $door = $this->openDoor($calendar, $day, $now);

        return app(AudioResponse::class)->make($request, $door->audio_path, $door->audio_mime);
    }

    protected function imageFile(?string $path, string $cacheControl): BinaryFileResponse
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => $cacheControl,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function openDoor(Calendar $calendar, int $day, CarbonInterface $now): CalendarDoor
    {
        $door = $calendar->doors()->where('day', $day)->firstOrFail()->setRelation('calendar', $calendar);

        abort_unless($door->isOpen($now), 403);

        return $door;
    }
}
