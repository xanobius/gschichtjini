<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesCalendar;
use App\Models\Calendar;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CalendarController extends Controller
{
    use ServesCalendar;

    public function show(string $subdomain): Response
    {
        return $this->page($this->calendar($subdomain), now(), $this->url(...));
    }

    public function background(string $subdomain): BinaryFileResponse
    {
        return $this->imageFile($this->calendar($subdomain)->background_path, 'public, max-age=604800');
    }

    public function door(string $subdomain, int $day): Response
    {
        return $this->doorContent($this->calendar($subdomain), $day, now(), $this->url(...));
    }

    public function image(string $subdomain, int $day): BinaryFileResponse
    {
        return $this->doorImage($this->calendar($subdomain), $day, now());
    }

    public function audio(Request $request, string $subdomain, int $day): BinaryFileResponse
    {
        return $this->doorAudio($request, $this->calendar($subdomain), $day, now());
    }

    private function url(string $path): string
    {
        return '/'.$path;
    }

    private function calendar(string $subdomain): Calendar
    {
        return Calendar::forSubdomain($subdomain) ?? abort(404);
    }
}
