<x-guest-layout :title="__('app.auth.'.$kind.'_title')" :text="$kind === 'invitation' ? __('app.auth.invitation_text') : null">
    <form method="POST" action="{{ $action }}" class="grid gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" type="email" :label="__('app.auth.email')" :value="$email" autocomplete="username" readonly required />
        <x-field name="password" type="password" :label="__('app.auth.password')" :hint="__('app.auth.password_hint')" autocomplete="new-password" minlength="8" required />
        <x-field name="password_confirmation" type="password" :label="__('app.auth.password_confirmation')" autocomplete="new-password" minlength="8" required />
        <button class="btn">{{ __('app.auth.'.$kind.'_button') }}</button>
    </form>
</x-guest-layout>
