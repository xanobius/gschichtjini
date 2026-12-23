@props(['label', 'autofill' => false, 'options' => null, 'submit' => null])
<div data-passkeys data-error="{{ __('app.passkeys.error') }}" data-throttled="{{ __('app.passkeys.throttled') }}" data-rejected="{{ __('app.passkeys.rejected') }}"
     @if ($autofill) data-passkey-autofill @endif
     {{ $attributes->class('data-unsupported:hidden') }}>
    <button type="button" class="btn-outline w-full" data-passkey-verify
            @if ($options) data-options="{{ $options }}" data-submit="{{ $submit }}" @endif>
        <x-ui-icon name="passkey" />{{ $label }}
    </button>
    <p data-passkey-message role="alert" class="mt-3 text-sm font-medium text-red-700" hidden></p>
</div>
