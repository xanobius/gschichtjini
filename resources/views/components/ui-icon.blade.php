@props(['name'])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->class('size-6') }}>
    @switch($name)
        @case('play') <path d="M7 4.5v15l12-7.5z" fill="currentColor" /> @break
        @case('pause') <path d="M8 5v14M16 5v14" stroke-width="4" /> @break
        @case('previous') <path d="M19 5v14L9 12z" fill="currentColor" /><path d="M5 5v14" /> @break
        @case('next') <path d="M5 5v14l10-7z" fill="currentColor" /><path d="M19 5v14" /> @break
        @case('back') <path d="M4 4v5h5" /><path d="M4.5 9A8.5 8.5 0 1 1 3.5 13" /> @break
        @case('forward') <path d="M20 4v5h-5" /><path d="M19.5 9A8.5 8.5 0 1 0 20.5 13" /> @break
        @case('down') <path d="m5 9 7 7 7-7" /> @break
        @case('playing') <path d="M5 10v4M10 6v12M15 9v6M20 7v10" /> @break
        @case('passkey') <circle cx="9" cy="8" r="4" /><path d="M2.5 20a6.5 6.5 0 0 1 10-5.5" /><circle cx="18" cy="12.5" r="2.5" /><path d="M18 15v6l2-1.5" /> @break
    @endswitch
</svg>
