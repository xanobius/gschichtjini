<x-app-layout :title="__('app.library')">
    @if ($current)
        <a href="{{ route('books.show', $current->audiobook) }}" wire:navigate
           class="on-night mb-10 flex items-center gap-4 rounded-3xl bg-night p-3 pr-5 text-white md:gap-6 md:p-4 md:pr-8">
            <x-cover :book="$current->audiobook" class="w-24 shrink-0 md:w-32" />
            <span class="min-w-0">
                <span class="block text-sm font-semibold text-marigold">{{ __('app.continue') }}</span>
                <span class="mt-1 block truncate font-display text-xl font-bold md:text-2xl">{{ $current->audiobook->title }}</span>
                <span class="mt-1 block truncate text-white/75">{{ $current->chapter->title }}</span>
            </span>
        </a>
    @endif

    <h1 class="font-display text-3xl font-bold tracking-tight">{{ __('app.library') }}</h1>

    @if ($books->isEmpty())
        <div class="mt-6 rounded-3xl bg-white p-8">
            <p class="font-display text-xl font-bold">{{ __('app.empty_title') }}</p>
            <p class="mt-2 text-muted">{{ __('app.empty_text') }}</p>
        </div>
    @else
        <ul class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 md:gap-x-6 lg:grid-cols-4">
            @foreach ($books as $book)
                <li>
                    <a href="{{ route('books.show', $book) }}" wire:navigate class="group block rounded-2xl">
                        <x-cover :book="$book" />
                        <span class="mt-3 block leading-snug font-semibold group-hover:underline">{{ $book->title }}</span>
                        @if ($book->author)
                            <span class="block text-sm text-muted">{{ $book->author }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
