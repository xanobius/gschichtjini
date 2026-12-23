<div data-passkeys data-error="{{ __('app.passkeys.error') }}" data-throttled="{{ __('app.passkeys.throttled') }}" data-rejected="{{ __('app.passkeys.rejected') }}" class="passkey-login" wire:ignore>
    <x-filament::button type="button" color="gray" icon="heroicon-o-finger-print" data-passkey-verify data-redirect="{{ route('filament.admin.pages.dashboard') }}">
        {{ __('app.passkeys.login') }}
    </x-filament::button>
    <p data-passkey-message role="alert" class="audio-upload-error" hidden></p>
</div>
