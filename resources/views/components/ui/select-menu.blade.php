<div
    class="crm-select relative"
    x-data="crmSelect()"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    @resize.window="open && positionMenu()"
    @scroll.window="open && positionMenu()"
>
    {{ $slot }}

    <button
        type="button"
        x-ref="trigger"
        @click="toggle()"
        :aria-expanded="open"
        class="crm-input flex w-full min-w-40 items-center justify-between gap-2 text-start"
    >
        <span class="truncate" x-text="label"></span>
        <svg class="h-4 w-4 shrink-0 text-text-secondary" :class="open ? 'rotate-180' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <ul
        x-show="open"
        x-cloak
        :style="menuStyle"
        class="fixed z-[60] max-h-60 overflow-auto rounded-lg border border-border bg-input py-1 shadow-lg"
    >
        <template x-for="option in options" :key="option.index">
            <li>
                <button
                    type="button"
                    class="w-full px-3 py-2 text-start text-sm"
                    :class="option.selected ? 'bg-primary/15 text-primary' : 'text-text-primary hover:bg-slate-800'"
                    :disabled="option.disabled"
                    @click="choose(option.index)"
                    x-text="option.text"
                ></button>
            </li>
        </template>
    </ul>
</div>
