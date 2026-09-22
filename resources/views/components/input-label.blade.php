@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm t-label']) }}>
    {{ $value ?? $slot }}
</label>
