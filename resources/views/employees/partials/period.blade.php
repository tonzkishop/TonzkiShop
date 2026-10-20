{{--
    From / To date filter with quick presets. Expects $from and $to (Carbon) and $action (URL).
--}}
<form method="GET" action="{{ $action }}" class="t-card rounded-xl border px-4 sm:px-6 py-4 mb-4 sm:mb-6 flex flex-col lg:flex-row lg:items-end gap-3">
    <div class="grid grid-cols-2 gap-3 lg:w-80">
        <div>
            <label for="period_from" class="t-field-label">From</label>
            <input id="period_from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="t-input t-control">
        </div>
        <div>
            <label for="period_to" class="t-field-label">To</label>
            <input id="period_to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="t-input t-control">
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <x-date-presets :from="$from" :to="$to"
            :url="fn ($presetFrom, $presetTo) => $action.'?from='.$presetFrom.'&to='.$presetTo" />
        <x-button type="submit">Apply</x-button>
    </div>
</form>
