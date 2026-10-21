{{--
    Theme + accent picker. Bound to the root themeManager() on <html>, so it works
    anywhere inside the app layout. Changes apply instantly and save automatically
    to the signed-in user (PATCH /profile/appearance) — no form submit needed.
    With :instant="false" (inside a form) changes are only previewed, and the
    form submits them as `theme` and `accent`.
--}}
@props(['instant' => true])
@php($save = $instant ? 'true' : 'false')
<div class="space-y-6">
    @unless ($instant)
        <input type="hidden" name="theme" :value="theme">
        <input type="hidden" name="accent" :value="accent">
    @endunless

    <div>
        <div class="text-xs font-semibold t-text-muted uppercase tracking-wider mb-3">Mode</div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach ([
                'light'    => ['label' => 'Light',    'hint' => 'Clean & bright'],
                'dark'     => ['label' => 'Dark',     'hint' => 'Easy on the eyes'],
                'eye-care' => ['label' => 'Eye Care', 'hint' => 'Warm & soothing'],
                'system'   => ['label' => 'System',   'hint' => 'Follows your device'],
            ] as $id => $opt)
                <button type="button" @click="setTheme('{{ $id }}', {{ $save }}); $dispatch('input')"
                    class="flex flex-col items-start gap-1 px-4 py-3 rounded-lg border text-sm font-medium transition-all text-left"
                    :class="theme === '{{ $id }}' ? 't-btn-accent border-transparent' : 't-btn-secondary'">
                    <span>{{ $opt['label'] }}</span>
                    <span class="text-xs opacity-70 font-normal">{{ $opt['hint'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div>
        <div class="text-xs font-semibold t-text-muted uppercase tracking-wider mb-3">Accent</div>
        <div class="flex items-center gap-4">
            <template x-for="a in accents" :key="a.id">
                <button type="button" @click="setAccent(a.id, {{ $save }}); $dispatch('input')" :title="a.label" :aria-label="a.label + ' accent'"
                    class="w-9 h-9 rounded-full transition-transform hover:scale-110 focus:outline-none"
                    :class="accent === a.id ? 't-ring-accent' : ''"
                    :style="'background-color:' + a.swatch">
                    <svg x-show="accent === a.id" class="w-5 h-5 mx-auto text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                </button>
            </template>
        </div>
    </div>
</div>
