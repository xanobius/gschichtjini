<x-calendar-layout :$calendar :$background :$previewDate>
    <main>
        @include('calendar.partials.header')
        <div class="cabinet">@include('calendar.partials.doors')</div>
    </main>
</x-calendar-layout>
