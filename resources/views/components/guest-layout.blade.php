@props(['title', 'text' => null])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <x-head :title="$title" />
</head>
<body class="flex min-h-dvh flex-col bg-night md:grid md:grid-cols-[1fr_minmax(26rem,38rem)]">
    <div class="px-6 pt-[calc(env(safe-area-inset-top)+3rem)] pb-10 text-white md:self-end md:p-14">
        <p class="font-display text-4xl leading-none font-bold tracking-tight text-balance hyphens-auto md:text-6xl">{{ config('app.name') }}</p>
        <div class="mt-6 h-1.5 w-20 rounded-full bg-marigold"></div>
    </div>
    <main class="grow rounded-t-3xl bg-mist px-6 py-10 md:grid md:min-h-dvh md:content-center md:rounded-none md:px-14">
        <div class="mx-auto w-full max-w-sm">
            <h1 class="font-display text-2xl font-bold">{{ $title }}</h1>
            @if ($text)
                <p class="mt-2 text-muted">{{ $text }}</p>
            @endif
            @if (session('status'))
                <p role="status" class="mt-6 rounded-xl bg-white p-4">{{ session('status') }}</p>
            @endif
            <div class="mt-8">{{ $slot }}</div>
        </div>
    </main>
</body>
</html>
