{{-- Banner on the detail page of a deactivated record, with a one-click Reactivate. --}}
@props(['action', 'description'])

<div {{ $attributes->merge(['class' => 't-warning-bg border rounded-xl px-4 py-3 mb-4 sm:mb-6 flex flex-col sm:flex-row sm:items-center gap-3']) }} role="status">
    <div class="flex items-start gap-3 flex-1 min-w-0">
        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
        <div class="text-sm">
            <span class="font-semibold">Inactive.</span>
            <span class="t-text-secondary">{{ $description }}</span>
        </div>
    </div>
    <form action="{{ $action }}" method="POST" class="shrink-0">
        @csrf
        @method('PATCH')
        <x-button type="submit" size="sm">Reactivate</x-button>
    </form>
</div>
