<x-guest-layout :title="__('app.auth.forgot_title')" :text="__('app.auth.forgot_text')">
    <form method="POST" action="{{ route('password.email') }}" class="grid gap-5">
        @csrf
        <x-field name="email" type="email" :label="__('app.auth.email')" autocomplete="username" autocapitalize="none" required />
        <button class="btn">{{ __('app.auth.send_link') }}</button>
        <a href="{{ route('login') }}" class="link justify-self-center py-2">{{ __('app.auth.back_to_login') }}</a>
    </form>
</x-guest-layout>
