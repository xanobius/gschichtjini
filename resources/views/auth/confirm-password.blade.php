<x-guest-layout :title="__('app.passkeys.confirm_title')" :text="__('app.passkeys.confirm_text')">
    @if ($hasPasskeys)
        <x-passkey-button class="mb-6 border-b border-night/15 pb-6" :label="__('app.passkeys.confirm')"
                          :options="route('passkey.confirm-options', absolute: false)" :submit="route('passkey.confirm', absolute: false)" />
    @endif
    <form method="POST" action="{{ route('password.confirm') }}" class="grid gap-5">
        @csrf
        <x-field name="password" type="password" :label="__('app.auth.password')" autocomplete="current-password" required />
        <button class="btn">{{ __('app.passkeys.confirm_button') }}</button>
        <a href="{{ route('library') }}" class="link justify-self-center py-2">{{ __('app.back') }}</a>
    </form>
</x-guest-layout>
