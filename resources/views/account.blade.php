<x-app-layout :title="__('app.passkeys.title')">
    <a href="{{ route('library') }}" wire:navigate class="link inline-block py-2">{{ __('app.back') }}</a>

    <section class="mt-4 max-w-xl" data-passkeys data-error="{{ __('app.passkeys.error') }}" data-throttled="{{ __('app.passkeys.throttled') }}"
             data-exists="{{ __('app.passkeys.exists') }}">
        <h1 class="font-display text-3xl font-bold tracking-tight">{{ __('app.passkeys.title') }}</h1>
        <p class="mt-2 text-muted">{{ __('app.passkeys.intro') }}</p>

        @if ($passkeys->isEmpty())
            <p class="mt-6 rounded-2xl bg-white p-5">{{ __('app.passkeys.empty') }}</p>
        @else
            <ul class="mt-6 overflow-hidden rounded-2xl bg-white">
                @foreach ($passkeys as $passkey)
                    <li class="flex items-center gap-4 border-b border-night/10 py-3 pr-2 pl-5 last:border-0">
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold break-words">{{ $passkey->name }}</span>
                            <span class="block text-sm text-muted">
                                {{ $passkey->authenticator ? $passkey->authenticator.', ' : '' }}{{ __('app.passkeys.created', ['date' => $passkey->created_at->timezone(config('platform.calendar_timezone'))->isoFormat('LL')]) }},
                                {{ $passkey->last_used_at ? __('app.passkeys.last_used', ['date' => $passkey->last_used_at->diffForHumans()]) : __('app.passkeys.never_used') }}
                            </span>
                        </span>
                        <form method="POST" action="{{ route('passkey.destroy', $passkey) }}" onsubmit="return confirm(@js(__('app.passkeys.delete_confirm')))">
                            @csrf
                            @method('DELETE')
                            <button class="min-h-11 px-3 text-sm font-medium text-red-700" aria-label="{{ __('app.passkeys.delete_named', ['name' => $passkey->name]) }}">{{ __('app.passkeys.delete') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <form class="mt-6 grid gap-4 in-data-unsupported:hidden sm:grid-cols-[1fr_auto] sm:items-end" data-passkey-register>
            <x-field name="name" :label="__('app.passkeys.name')" maxlength="100" autocomplete="off" required />
            <button class="btn">{{ __('app.passkeys.add') }}</button>
        </form>
        <p data-passkey-message role="alert" class="mt-3 text-sm font-medium text-red-700" hidden></p>
        <p class="mt-6 hidden rounded-2xl bg-white p-5 in-data-unsupported:block">{{ __('app.passkeys.unsupported') }}</p>
    </section>
</x-app-layout>
