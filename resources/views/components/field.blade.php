@props(['name', 'label', 'type' => 'text', 'hint' => null, 'value' => null])
<div>
    <label for="{{ $name }}" class="mb-1.5 block font-medium">{{ $label }}</label>
    <input
        id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" @enderror
        @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-note" @endif
        {{ $attributes->class('field') }}
    >
    @if ($errors->has($name))
        <p id="{{ $name }}-note" class="mt-1.5 text-sm font-medium text-red-700">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p id="{{ $name }}-note" class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
    @endif
</div>
