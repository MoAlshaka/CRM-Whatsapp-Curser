@props([
    'label' => '',
    'value' => '',
    'trend' => null,
])

<div {{ $attributes->merge(['class' => 'crm-card']) }}>
    <p class="text-sm text-text-secondary">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold text-text-primary">{{ $value }}</p>
    @if ($trend)
        <span class="mt-1 inline-block text-xs text-primary">{{ $trend }}</span>
    @endif
</div>
