@props([
    'title' => '',
    'subtitle' => '',
])

<header class="flex h-16 items-center justify-between border-b border-slate-700/50 bg-base/80 px-6 backdrop-blur">
    <div>
        <h2 class="font-semibold text-text-primary">{{ $title }}</h2>
        @if ($subtitle)
            <p class="text-sm text-text-secondary">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="flex items-center gap-3">
        <x-ui.locale-switcher />
        <livewire:app.notifications.dropdown />
    </div>
</header>
