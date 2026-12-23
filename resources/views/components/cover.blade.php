@props(['book'])
{{-- Books without a cover get a typographic one, coloured by their id. --}}
@php($hue = [250, 340, 165, 25, 205][$book->id % 5])
<div {{ $attributes->class('relative aspect-square overflow-hidden rounded-2xl') }} style="background: oklch(0.42 0.13 {{ $hue }})">
    @if ($book->cover_path)
        <img src="{{ route('books.cover', $book) }}?v={{ $book->updated_at?->timestamp }}" alt="" class="size-full object-cover" loading="lazy">
    @else
        <span class="absolute inset-0 flex items-end p-[10%] font-display text-lg leading-tight font-bold text-balance break-words hyphens-auto text-white" aria-hidden="true">{{ Str::limit($book->title, 50) }}</span>
    @endif
</div>
