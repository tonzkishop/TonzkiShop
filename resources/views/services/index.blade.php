<x-app-layout>
    <x-page-header title="Services" subtitle="Labor the shop offers. Prices and commissions here are the defaults used in New Sale.">
        @if (config('services.customer_site.url'))
            <x-button variant="secondary" :href="rtrim(config('services.customer_site.url'), '/').'/#services'" target="_blank" rel="noopener">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                View on website
            </x-button>
        @endif
        <x-button :href="route('services.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Add service
        </x-button>
    </x-page-header>

    <x-card :flush="true">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b t-border">
            <form action="{{ route('services.index') }}" method="GET" class="relative flex-1 max-w-md" role="search">
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </span>
                <label for="service_search" class="sr-only">Search services</label>
                <input id="service_search" type="search" name="search" value="{{ request('search') }}" placeholder="Search services…" class="t-input t-control t-control-icon">
            </form>
            <div class="flex items-center gap-3 text-sm t-text-muted">
                @if (request('search'))
                    <a href="{{ route('services.index') }}" class="font-medium t-link">Clear search</a>
                @endif
                <span>{{ number_format($services->total()) }} offered</span>
            </div>
        </div>

        @if ($services->isEmpty())
            @if (request('search'))
                <x-empty-state title="No services match" description="Try a different name.">
                    <x-button variant="secondary" size="sm" :href="route('services.index')">Clear search</x-button>
                </x-empty-state>
            @else
                <x-empty-state title="No services yet" description="Add the labor you charge for, like oil changes and tune-ups.">
                    <x-button size="sm" :href="route('services.create')">Add service</x-button>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Service</th>
                            <th scope="col" class="t-num">Price</th>
                            <th scope="col" class="t-num">Default commission</th>
                            <th scope="col" class="t-num">Times sold</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td data-label="Service">
                                    <a href="{{ route('services.edit', $service) }}" class="font-medium t-text-heading hover:text-[var(--color-accent)]">{{ $service->name }}</a>
                                    @if ($service->description)
                                        <div class="text-xs t-text-muted mt-0.5 max-w-md">{{ Str::limit($service->description, 90) }}</div>
                                    @endif
                                </td>
                                <td data-label="Price" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($service->price)</td>
                                <td data-label="Commission" class="t-num whitespace-nowrap">@money($service->default_commission)</td>
                                <td data-label="Times sold" class="t-num">{{ number_format($service->times_sold) }}</td>
                                <td data-label="Actions" class="text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-button variant="ghost" size="sm" :href="route('services.edit', $service)">Edit<span class="sr-only"> {{ $service->name }}</span></x-button>
                                        <form action="{{ route('services.destroy', $service) }}" method="POST" onsubmit="return confirm('Stop offering {{ addslashes($service->name) }}? Past sales keep it.');">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-danger)]!">Remove<span class="sr-only"> {{ $service->name }}</span></x-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($services->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t t-border">
                {{ $services->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
