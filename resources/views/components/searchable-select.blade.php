@props([
    'label',
    'searchModel',
    'selectAction',
    'options' => [],
    'searchValue' => '',
    'selectedValue' => null,
    'placeholder' => 'Ketik untuk mencari...',
    'minimumCharacters' => 2,
    'emptyText' => 'Data tidak ditemukan.',
    'optionIcon' => 'map',
    'compact' => false,
])

<div
    x-data="{
        open: false,
        dropdownStyle: '',
        updateDropdownPosition() {
            const rect = this.$refs.trigger.getBoundingClientRect();
            const below = window.innerHeight - rect.bottom - 16;
            const above = rect.top - 16;
            const placeAbove = below < 160 && above > below;
            const maxHeight = Math.min(288, Math.max(80, placeAbove ? above : below));
            if (placeAbove) {
                const bottom = Math.max(8, window.innerHeight - rect.top + 8);
                this.dropdownStyle = `left: ${rect.left}px; bottom: ${bottom}px; width: ${rect.width}px; max-height: ${maxHeight}px`;
            } else {
                this.dropdownStyle = `left: ${rect.left}px; top: ${rect.bottom + 8}px; width: ${rect.width}px; max-height: ${maxHeight}px`;
            }
        },
    }"
    x-init="$watch('open', value => value && $nextTick(() => updateDropdownPosition()))"
    @click.outside="open = false"
    @resize.window="open && updateDropdownPosition()"
    @scroll.window="open && updateDropdownPosition()"
    @scroll.document.capture="open && updateDropdownPosition()"
    class="relative min-w-0"
>
    <label class="block">
        <span class="{{ $compact ? 'sr-only' : 'mb-2 block text-sm font-bold text-stone-700' }}">{{ $label }}</span>
        <span class="relative block">
            <input type="search"
                   x-ref="trigger"
                   wire:model.live.debounce.500ms="{{ $searchModel }}"
                   @focus="open = true"
                   @input="open = true"
                   autocomplete="off"
                   placeholder="{{ $placeholder }}"
                   class="{{ $compact ? 'h-11' : 'h-12' }} w-full rounded-2xl border border-stone-200 bg-white px-4 pr-11 text-sm font-medium text-stone-700 outline-none transition placeholder:text-stone-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100">
            <span class="pointer-events-none absolute right-3 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-xl bg-stone-50 text-stone-500">
                <x-icon name="search" class="h-4 w-4" />
            </span>
        </span>
    </label>

    <template x-teleport="body">
        <div x-cloak x-show="open" x-bind:style="dropdownStyle" class="fixed z-[100] overflow-y-auto rounded-2xl border border-stone-200 bg-white p-1.5 shadow-2xl shadow-stone-900/15">
            <div wire:loading wire:target="{{ $searchModel }}" class="px-3 py-4 text-center text-sm font-medium text-stone-400">
                Mencari data...
            </div>

            <div wire:loading.remove wire:target="{{ $searchModel }}">
                @if (mb_strlen(trim($searchValue)) < $minimumCharacters)
                    <p class="px-3 py-4 text-center text-sm text-stone-400">Ketik minimal {{ $minimumCharacters }} karakter.</p>
                @elseif (empty($options))
                    <p class="px-3 py-4 text-center text-sm text-stone-400">{{ $emptyText }}</p>
                @else
                    @foreach ($options as $option)
                        <button type="button"
                                wire:key="search-option-{{ $option['value'] }}"
                                wire:click="{{ $selectAction }}({{ Illuminate\Support\Js::from($option['value']) }})"
                                @click="open = false"
                                class="flex w-full cursor-pointer items-start gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-emerald-50">
                            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                                <x-icon :name="$optionIcon" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-stone-800">{{ $option['label'] }}</span>
                                @if (! empty($option['description']))
                                    <span class="mt-0.5 block truncate text-xs text-stone-400">{{ $option['description'] }}</span>
                                @endif
                            </span>
                            @if ((string) $selectedValue === (string) $option['value'])
                                <span class="mt-1 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-emerald-600 text-white">
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                </span>
                            @endif
                        </button>
                    @endforeach
                @endif
            </div>
        </div>
    </template>
</div>
