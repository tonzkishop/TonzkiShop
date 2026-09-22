@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 't-input border rounded-md shadow-sm focus:outline-none']) }}>
