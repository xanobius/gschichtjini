<x-calendar-layout :$calendar :$background :$previewDate>
    <div class="snow" aria-hidden="true">
        @for ($i = 0; $i < 36; $i++)
            <i style="left: {{ ($i * 37) % 100 }}%; --size: {{ 2 + ($i * 7) % 5 }}px; --time: {{ 11 + ($i * 5) % 13 }}s; --delay: -{{ ($i * 3) % 23 }}s; --drift: {{ (($i * 13) % 9) - 4 }}vw"></i>
        @endfor
    </div>
    <main>
        @include('calendar.partials.header')
        @include('calendar.partials.doors')
    </main>
    <svg class="hills" viewBox="0 0 1200 220" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 120C200 40 380 60 560 110s420 60 640-30v140H0z" opacity=".35" />
        <path d="M0 170c180-70 360-50 560-10s420 30 640-50v110H0z" />
    </svg>
</x-calendar-layout>
