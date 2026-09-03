@props([
    'title' => '',
    'onClose' => "\$set('showForm', false)",
])

<div
    {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4']) }}
    wire:click.self="{{ $onClose }}"
>
    <div class="crm-card w-full max-w-lg">
        <div class="mb-4 flex items-start justify-between gap-3 border-b border-slate-700/50 pb-4">
            <h3 class="text-lg font-semibold text-text-primary">{{ $title }}</h3>
            <button
                type="button"
                wire:click="{{ $onClose }}"
                class="crm-modal-close"
                aria-label="{{ __('app.close') }}"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
