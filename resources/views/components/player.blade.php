{{-- Mini player and full-screen player. All state lives in $store.player (resources/js/player.js). --}}
<div x-data x-cloak x-show="$store.player.book" class="on-night">
    {{-- Mini player --}}
    <div class="fixed inset-x-0 bottom-0 z-40 bg-night pb-[env(safe-area-inset-bottom)] text-white" role="region" aria-label="Player">
        <div class="h-1 bg-white/20"><div class="h-full bg-marigold" x-bind:style="`width: ${$store.player.percent}%`"></div></div>
        <div class="mx-auto flex max-w-5xl items-center gap-1 px-2 py-2 md:px-6">
            <button type="button" class="flex min-w-0 flex-1 items-center gap-3 rounded-xl p-1 text-left" x-on:click="$store.player.open = true">
                <img x-show="$store.player.book?.cover" x-bind:src="$store.player.book?.cover ?? ''" alt="" class="size-12 shrink-0 rounded-lg object-cover">
                <span class="min-w-0">
                    <span class="block truncate font-semibold" x-text="$store.player.chapter?.title"></span>
                    <span class="block truncate text-sm text-white/75" x-text="$store.player.book?.title"></span>
                </span>
                <span class="sr-only">{{ __('app.player.open') }}</span>
            </button>
            <button type="button" class="icon-btn relative hover:bg-white/10" x-on:click="$store.player.skip(-15)" aria-label="{{ __('app.player.back15') }}">
                <x-player-icon name="back" class="size-8" /><span class="absolute mt-1 text-[10px] font-bold" aria-hidden="true">15</span>
            </button>
            <button type="button" class="icon-btn bg-marigold text-night" x-on:click="$store.player.toggle()"
                    x-bind:aria-label="$store.player.playing ? @js(__('app.player.pause')) : @js(__('app.player.play'))">
                <x-player-icon name="pause" x-show="$store.player.playing" />
                <x-player-icon name="play" x-show="!$store.player.playing" />
            </button>
        </div>
        <p x-show="$store.player.failed" role="alert" class="px-4 pb-3 text-center text-sm" x-text="$store.player.unsupported ? @js(__('app.player.unsupported')) : @js(__('app.player.error'))"></p>
    </div>

    {{-- Full screen --}}
    <div x-show="$store.player.open" x-trap.noscroll.inert="$store.player.open" x-on:keydown.escape.window="$store.player.open = false"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
         role="dialog" aria-modal="true" x-bind:aria-label="$store.player.book?.title"
         class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-night pt-[env(safe-area-inset-top)] pb-[calc(env(safe-area-inset-bottom)+1.5rem)] text-white">
        <div class="mx-auto flex max-w-md flex-col px-5">
            <button type="button" class="icon-btn my-1 -ml-3 hover:bg-white/10" x-on:click="$store.player.open = false" aria-label="{{ __('app.player.close') }}">
                <x-player-icon name="down" class="size-7" />
            </button>

            <img x-show="$store.player.book?.cover" x-bind:src="$store.player.book?.cover ?? ''" alt="" class="mx-auto aspect-square w-[min(70vw,42dvh)] rounded-3xl object-cover">

            <p class="mt-6 font-display text-2xl leading-tight font-bold text-balance" x-text="$store.player.chapter?.title"></p>
            <p class="mt-1 text-white/75" x-text="$store.player.book?.title"></p>

            <input type="range" class="seek mt-4" min="0" step="1" aria-label="{{ __('app.player.seek') }}"
                   x-bind:max="Math.floor($store.player.duration) || 1"
                   x-bind:value="Math.floor($store.player.time)"
                   x-bind:style="`--p: ${$store.player.percent}%`"
                   x-bind:aria-valuetext="$store.player.format($store.player.time)"
                   x-on:input="$store.player.seek(Number($event.target.value))">
            <div class="-mt-1 flex justify-between text-sm text-white/75 tabular-nums">
                <span x-text="$store.player.format($store.player.time)"></span>
                <span x-text="'-' + $store.player.format($store.player.duration - $store.player.time)"></span>
            </div>

            <div class="mt-4 flex items-center justify-between">
                <button type="button" class="icon-btn hover:bg-white/10" x-on:click="$store.player.previous()" aria-label="{{ __('app.player.previous') }}"><x-player-icon name="previous" /></button>
                <button type="button" class="icon-btn relative hover:bg-white/10" x-on:click="$store.player.skip(-15)" aria-label="{{ __('app.player.back15') }}">
                    <x-player-icon name="back" class="size-10" /><span class="absolute mt-1 text-xs font-bold" aria-hidden="true">15</span>
                </button>
                <button type="button" class="grid size-20 place-items-center rounded-full bg-marigold text-night" x-on:click="$store.player.toggle()"
                        x-bind:class="$store.player.waiting && 'animate-pulse'"
                        x-bind:aria-label="$store.player.playing ? @js(__('app.player.pause')) : @js(__('app.player.play'))">
                    <x-player-icon name="pause" x-show="$store.player.playing" class="size-9" />
                    <x-player-icon name="play" x-show="!$store.player.playing" class="size-9" />
                </button>
                <button type="button" class="icon-btn relative hover:bg-white/10" x-on:click="$store.player.skip(30)" aria-label="{{ __('app.player.forward30') }}">
                    <x-player-icon name="forward" class="size-10" /><span class="absolute mt-1 text-xs font-bold" aria-hidden="true">30</span>
                </button>
                <button type="button" class="icon-btn hover:bg-white/10 disabled:opacity-40" x-on:click="$store.player.next()" x-bind:disabled="!$store.player.hasNext" aria-label="{{ __('app.player.next') }}"><x-player-icon name="next" /></button>
            </div>

            <p x-show="$store.player.failed" role="alert" class="mt-4 rounded-xl bg-white/10 p-3 text-center text-sm" x-text="$store.player.unsupported ? @js(__('app.player.unsupported')) : @js(__('app.player.error'))"></p>

            <h2 class="mt-8 font-semibold">{{ __('app.player.speed') }}</h2>
            <div class="-mx-5 mt-2 flex gap-2 overflow-x-auto px-5 py-1">
                <template x-for="rate in $store.player.rates" x-bind:key="rate">
                    <button type="button" class="chip" x-on:click="$store.player.setRate(rate)" x-bind:aria-pressed="$store.player.rate === rate" x-text="rate + '×'"></button>
                </template>
            </div>

            <h2 class="mt-6 font-semibold">{{ __('app.player.sleep') }}</h2>
            <div class="-mx-5 mt-2 flex gap-2 overflow-x-auto px-5 py-1">
                @foreach (['off' => __('app.player.sleep_off'), 'chapter' => __('app.player.sleep_chapter'), 15 => null, 30 => null, 45 => null, 60 => null] as $value => $label)
                    <button type="button" class="chip" x-on:click="$store.player.setSleep(@js($value))" x-bind:aria-pressed="$store.player.sleep === @js($value)">{{ $label ?? __('app.player.sleep_minutes', ['m' => $value]) }}</button>
                @endforeach
            </div>

            <h2 class="mt-6 font-semibold">{{ __('app.player.chapters') }}</h2>
            <ol class="mt-2 overflow-hidden rounded-2xl bg-white/10">
                <template x-for="(chapter, i) in $store.player.book?.chapters ?? []" x-bind:key="chapter.id">
                    <li class="border-b border-white/10 last:border-0">
                        <button type="button" class="flex min-h-13 w-full items-center gap-3 px-4 py-3 text-left -outline-offset-2 aria-[current]:font-semibold aria-[current]:text-marigold"
                                x-bind:aria-current="$store.player.index === i ? 'true' : null"
                                x-on:click="$store.player.index === i ? $store.player.toggle() : $store.player.goTo(i, 0, true)">
                            <span class="min-w-0 flex-1" x-text="chapter.title"></span>
                            <span class="shrink-0 text-sm tabular-nums" x-text="chapter.duration ? $store.player.format(chapter.duration) : ''"></span>
                        </button>
                    </li>
                </template>
            </ol>
        </div>
    </div>
</div>
