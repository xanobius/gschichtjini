<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesCalendar;
use App\Models\Calendar;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Lets admins see a calendar, published or not, as it will look on any date (?date=2026-12-10). */
class CalendarPreviewController extends Controller
{
    use ServesCalendar;

    public function show(Request $request, Calendar $calendar): Response
    {
        $now = $this->now($request, $calendar);

        return $this->page($calendar, $now, $this->url($request, $calendar), $now);
    }

    public function background(Calendar $calendar): BinaryFileResponse
    {
        return $this->imageFile($calendar->background_path, 'private, max-age=3600');
    }

    public function door(Request $request, Calendar $calendar, int $day): Response
    {
        return $this->doorContent($calendar, $day, $this->now($request, $calendar), $this->url($request, $calendar));
    }

    public function image(Request $request, Calendar $calendar, int $day): BinaryFileResponse
    {
        return $this->doorImage($calendar, $day, $this->now($request, $calendar));
    }

    public function audio(Request $request, Calendar $calendar, int $day): BinaryFileResponse
    {
        return $this->doorAudio($request, $calendar, $day, $this->now($request, $calendar));
    }

    private function now(Request $request, Calendar $calendar): CarbonImmutable
    {
        $request->validate(['date' => 'nullable|date_format:Y-m-d']);

        return CarbonImmutable::parse(
            $request->query('date') ?: "{$calendar->year}-12-24",
            config('platform.calendar_timezone'),
        )->startOfDay();
    }

    /** @return Closure(string): string */
    private function url(Request $request, Calendar $calendar): Closure
    {
        $date = $this->now($request, $calendar)->toDateString();

        return fn (string $path): string => "/preview/{$calendar->id}/{$path}?date={$date}";
    }
}
