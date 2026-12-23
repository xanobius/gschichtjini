<p class="sheet-day">{{ $door->day }}</p>
@if ($door->title)
    <h2>{{ $door->title }}</h2>
@endif
@if ($image)
    <img src="{{ $image }}" alt="{{ $door->title ?: __('app.calendar.image_alt', ['day' => $door->day]) }}">
@endif
@if ($audio)
    <audio controls preload="metadata" src="{{ $audio }}"></audio>
    @if ($door->audio_mime === 'audio/ogg')
        <p class="sheet-unsupported" hidden>{{ __('app.player.unsupported') }}</p>
    @endif
@endif
@if ($door->text)
    <div class="sheet-text">{!! Str::sanitizeHtml($door->text) !!}</div>
@endif
@unless ($door->hasContent())
    <p>{{ __('app.calendar.empty') }}</p>
@endunless
