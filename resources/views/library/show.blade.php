<x-app-layout :title="$book->title">
    <a href="{{ route('library') }}" wire:navigate class="link inline-block py-2">{{ __('app.back') }}</a>

    <article x-data="bookPage(@js($player))" class="mt-4 grid gap-8 md:grid-cols-[18rem_1fr] md:gap-12">
        <div class="md:sticky md:top-8 md:self-start">
            <x-cover :book="$book" class="mx-auto w-56 md:w-full" />
        </div>

        <div class="min-w-0">
            <h1 class="font-display text-3xl leading-tight font-bold tracking-tight text-balance md:text-4xl">{{ $book->title }}</h1>
            @if ($book->author)
                <p class="mt-2 text-lg">{{ $book->author }}</p>
            @endif
            @if ($book->narrator)
                <p class="text-muted">{{ __('app.narrated_by', ['name' => $book->narrator]) }}</p>
            @endif

            @if ($chapters->isEmpty())
                <p class="mt-8 rounded-2xl bg-white p-6">{{ __('app.no_chapters') }}</p>
            @else
                <button type="button" class="btn mt-6 w-full sm:w-auto" x-on:click="toggle()">
                    <x-player-icon name="pause" x-show="isPlaying" x-cloak />
                    <x-player-icon name="play" x-show="!isPlaying" />
                    <span x-text="@js(['play' => __('app.player.play'), 'resume' => __('app.player.resume'), 'restart' => __('app.player.restart'), 'pause' => __('app.player.pause')])[state]">{{ __('app.player.play') }}</span>
                </button>
            @endif

            @if ($book->description)
                <p class="mt-6 max-w-prose leading-relaxed whitespace-pre-line">{{ $book->description }}</p>
            @endif

            @if ($chapters->isNotEmpty())
                <div class="mt-10 flex items-baseline justify-between gap-4">
                    <h2 class="font-display text-xl font-bold">{{ __('app.chapters', ['count' => $chapters->count()]) }}</h2>
                    <span class="text-sm text-muted"><x-duration :seconds="$chapters->sum('duration_seconds')" /></span>
                </div>
                <ol class="mt-3 overflow-hidden rounded-2xl bg-white">
                    @foreach ($chapters as $chapter)
                        <li class="border-b border-night/10 last:border-0">
                            <button type="button" x-on:click="playChapter({{ $loop->index }})"
                                    x-bind:aria-current="isActive({{ $loop->index }}) ? 'true' : null"
                                    class="flex min-h-14 w-full items-center gap-4 px-4 py-3 text-left -outline-offset-2 hover:bg-mist aria-[current]:font-semibold aria-[current]:text-iris">
                                <span class="w-6 shrink-0 text-center tabular-nums">
                                    <span x-show="!isActive({{ $loop->index }})">{{ $loop->iteration }}</span>
                                    <x-player-icon name="playing" x-show="isActive({{ $loop->index }})" x-cloak class="mx-auto" />
                                </span>
                                <span class="min-w-0 flex-1">{{ $chapter->title }}</span>
                                @if ($chapter->duration_seconds)
                                    <span class="shrink-0 text-sm font-normal text-muted tabular-nums">{{ $chapter->duration_seconds >= 3600 ? gmdate('G:i:s', $chapter->duration_seconds) : (int) gmdate('i', $chapter->duration_seconds).gmdate(':s', $chapter->duration_seconds) }}</span>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </article>
</x-app-layout>
