@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <x-head :title="$title" />
    @livewireStyles
</head>
<body class="min-h-dvh pb-[calc(env(safe-area-inset-bottom)+6.5rem)]">
    <header class="on-night bg-night pt-[env(safe-area-inset-top)] text-white">
        <div class="mx-auto flex max-w-5xl items-center gap-1 px-4 py-2 sm:gap-2 md:px-8">
            <a href="{{ route('library') }}" wire:navigate class="mr-auto truncate py-2 font-display text-lg font-bold">{{ config('app.name') }}</a>
            @if (auth()->user()->is_admin)
                <a href="{{ url('/admin') }}" class="px-1.5 py-3 text-sm sm:px-3">{{ __('app.admin') }}</a>
            @endif
            <a href="{{ route('account') }}" class="px-1.5 py-3 text-sm sm:px-3">{{ __('app.passkeys.account') }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="px-1.5 py-3 text-sm sm:px-3">{{ __('app.logout') }}</button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8 md:px-8 md:py-12">{{ $slot }}</main>

    @persist('player')
        <x-player />
    @endpersist

    @livewireScripts
</body>
</html>
