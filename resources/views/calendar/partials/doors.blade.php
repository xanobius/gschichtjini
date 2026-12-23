<ol class="doors">
    @foreach ($doors as $door)
        <li>
            {{-- Locked doors only know their number and date. The content is not on this page at all. --}}
            <button
                type="button"
                class="door"
                data-day="{{ $door['day'] }}"
                @if ($door['open'])
                    data-url="{{ $door['url'] }}"
                    aria-label="{{ __('app.calendar.door', ['day' => $door['day']]) }}"
                @else
                    data-locked="{{ __('app.calendar.opens', ['day' => $door['day'], 'date' => $door['opens']]) }}"
                    aria-label="{{ __('app.calendar.opens', ['day' => $door['day'], 'date' => $door['opens']]) }}"
                @endif
            >
                <span class="door-inside" aria-hidden="true"></span>
                <span class="door-leaf" aria-hidden="true"><span class="door-number">{{ $door['day'] }}</span></span>
            </button>
        </li>
    @endforeach
</ol>
