@props(['label', 'for' => null, 'name' => null, 'hint' => null, 'required' => false])

{{--
    Label + control + hint + validation error. Put the input in the slot.
    `name` picks the validation error to show (defaults to `for`).
--}}
@php $errorKey = $name ?? $for; @endphp

<div {{ $attributes }}>
    <label @if ($for) for="{{ $for }}" @endif class="t-field-label">
        {{ $label }}
        @if ($required)
            <span class="t-danger" aria-hidden="true">*</span>
        @endif
    </label>

    {{ $slot }}

    @if ($hint)
        <p class="t-field-hint">{{ $hint }}</p>
    @endif

    @if ($errorKey)
        @error($errorKey)
            <p class="mt-1.5 text-sm t-danger">{{ $message }}</p>
        @enderror
    @endif
</div>
