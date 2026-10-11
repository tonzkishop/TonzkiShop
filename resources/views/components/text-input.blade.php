@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 't-input border rounded-lg focus:outline-none']) }}>
