@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm t-success']) }}>
        {{ $status }}
    </div>
@endif
