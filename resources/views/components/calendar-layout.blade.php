@props(['calendar', 'background' => null, 'previewDate' => null])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $calendar->color('background') }}">
    <title>{{ $calendar->title }}</title>
    @vite(['resources/css/calendar.css', 'resources/js/calendar.js'])
</head>
<body
    data-theme="{{ $calendar->theme->value }}"
    data-door-style="{{ $calendar->setting('door_style') }}"
    data-calendar="{{ $calendar->id }}{{ $previewDate ? '-preview' : '' }}"
    data-error="{{ __('app.calendar.error') }}"
    style="{{ $calendar->cssVariables() }}"
>
    @if ($background)
        <img class="backdrop" src="{{ $background }}" alt="">
    @endif

    @if ($previewDate)
        <form class="preview-bar" method="GET">
            <label for="date">{{ __('app.calendar.preview') }}</label>
            <input id="date" type="date" name="date" value="{{ $previewDate->toDateString() }}">
            <button>{{ __('app.calendar.preview_show') }}</button>
        </form>
    @endif

    {{ $slot }}

    <p class="toast" role="status" aria-live="polite"></p>

    <dialog class="sheet" aria-label="{{ $calendar->title }}">
        <form method="dialog"><button class="sheet-close" aria-label="{{ __('app.calendar.close') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
        </button></form>
        <div class="sheet-content"></div>
    </dialog>
</body>
</html>
