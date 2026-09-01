@php
    use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

    $current = app()->getLocale();
    $locales = ['ar' => 'العربية', 'en' => 'English'];
@endphp

<div class="flex items-center gap-1 rounded-lg border border-slate-700/50 bg-card p-1 text-sm">
    @foreach ($locales as $locale => $label)
        <a href="{{ LaravelLocalization::getLocalizedURL($locale, null, [], true) }}"
           @class([
               'rounded-md px-3 py-1.5 transition',
               'bg-primary/20 text-primary font-medium' => $current === $locale,
               'text-text-secondary hover:text-text-primary' => $current !== $locale,
           ])>
            {{ $label }}
        </a>
    @endforeach
</div>
