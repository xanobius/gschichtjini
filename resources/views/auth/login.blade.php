<x-guest-layout :title="__('app.auth.login_title')">
    <form method="POST" action="{{ route('login') }}" class="grid gap-5">
        @csrf
        <x-field name="email" type="email" :label="__('app.auth.email')" autocomplete="username webauthn" autocapitalize="none" required />
        <x-field name="password" type="password" :label="__('app.auth.password')" autocomplete="current-password" required />
        <label class="flex min-h-11 items-center gap-3">
            <input type="checkbox" name="remember" value="1" checked class="size-5 accent-iris">
            {{ __('app.auth.remember') }}
        </label>
        <button class="btn">{{ __('app.auth.login') }}</button>
        <a href="{{ route('password.request') }}" class="link justify-self-center py-2">{{ __('app.auth.forgot') }}</a>
    </form>
    <x-passkey-button class="mt-6 border-t border-night/15 pt-6" :label="__('app.passkeys.login')" autofill />
</x-guest-layout>
