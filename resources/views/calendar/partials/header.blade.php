<header class="intro">
    <h1>{{ $calendar->title }}</h1>
    @if ($calendar->setting('intro'))
        <p>{!! nl2br(e($calendar->setting('intro'))) !!}</p>
    @endif
</header>
