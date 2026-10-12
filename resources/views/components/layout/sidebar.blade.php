@props([
    'variant' => 'app',
])

@php
    $locale = app()->getLocale();
    $items = $variant === 'platform'
        ? [
            ['label' => __('app.dashboard'), 'route' => 'platform.dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            ['label' => __('app.tenants'), 'route' => 'platform.tenants', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
            ['label' => __('app.plans'), 'route' => 'platform.plans', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            ['label' => __('app.subscriptions'), 'route' => 'platform.subscriptions', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['label' => __('app.invoices'), 'route' => 'platform.invoices', 'icon' => 'M9 14l6-6m-5.5.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5zM4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z'],
            ['label' => __('platform.usage'), 'route' => 'platform.usage', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ['label' => __('platform.system_logs'), 'route' => 'platform.system.logs', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['label' => __('platform.failed_jobs'), 'route' => 'platform.system.failed-jobs', 'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ['label' => __('platform.whatsapp_channels'), 'route' => 'platform.channels', 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
            ['label' => __('platform.platform_users'), 'route' => 'platform.users', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
            ['label' => __('app.support'), 'route' => 'platform.support', 'icon' => 'M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z'],
        ]
        : [
            ['label' => __('app.dashboard'), 'route' => 'app.dashboard', 'permission' => 'dashboard.view', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            ['label' => __('app.inbox'), 'route' => 'app.inbox', 'permission' => 'conversations.view', 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
            ['label' => __('app.contacts'), 'route' => 'app.contacts', 'permission' => 'contacts.view', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ['label' => __('app.leads'), 'route' => 'app.leads', 'permission' => 'leads.view', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['label' => __('app.products'), 'route' => 'app.products', 'permission' => 'products.view', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
            ['label' => __('app.orders'), 'route' => 'app.orders', 'permission' => 'orders.view', 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
            ['label' => __('app.support'), 'route' => 'app.support', 'permission' => 'support.view', 'icon' => 'M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z'],
        ];

        if ($variant !== 'platform' && auth('web')->check()) {
            $navUser = auth('web')->user();
            $items = array_values(array_filter($items, function (array $item) use ($navUser) {
                return empty($item['permission']) || $navUser->can($item['permission']);
            }));
        }

        if ($variant !== 'platform' && auth('web')->check() && auth('web')->user()->can('billing.manage')) {
            $items[] = ['label' => __('app.billing'), 'route' => 'app.billing', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'];
        }

        if ($variant !== 'platform' && auth('web')->check()) {
            $staffUser = auth('web')->user();
            if ($staffUser->is_tenant_owner || $staffUser->can('users.manage') || $staffUser->can('team.view') || $staffUser->can('roles.view')) {
                $staffChildren = [];
                if ($staffUser->can('team.view') || $staffUser->can('users.manage')) {
                    $staffChildren[] = ['label' => __('app.team'), 'route' => 'app.team'];
                }
                if ($staffUser->can('roles.view') || $staffUser->can('users.manage')) {
                    $staffChildren[] = ['label' => __('app.roles'), 'route' => 'app.roles'];
                }

                if ($staffChildren !== []) {
                    $items[] = [
                        'label' => __('app.staff_and_roles'),
                        'route' => $staffChildren[0]['route'],
                        'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                        'children' => $staffChildren,
                    ];
                }
            }
        }

        if ($variant !== 'platform' && auth('web')->check() && (auth('web')->user()->is_tenant_owner || auth('web')->user()->can('settings.manage'))) {
            $items[] = ['label' => __('app.settings'), 'route' => 'app.settings', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'];
        }

        if ($variant !== 'platform' && auth('web')->check() && auth('web')->user()->can('reports.view')) {
            $items[] = ['label' => __('app.reports'), 'route' => 'app.reports', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'];
        }

    $sessionUser = $variant === 'platform' ? auth('platform')->user() : auth('web')->user();
    $displayName = $sessionUser?->name ?? '—';
    $displayEmail = $sessionUser?->email ?? '—';
    $initial = strtoupper(substr($displayName, 0, 1));
@endphp

<aside class="fixed inset-y-0 start-0 z-30 hidden w-64 flex-col border-e border-slate-700/50 bg-sidebar lg:flex">
    {{-- Header --}}
    <div class="flex shrink-0 items-center gap-3 border-b border-slate-700/50 px-6 py-5">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/20 text-primary">
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.884 9.884"/></svg>
        </div>
        <div class="min-w-0">
            <h1 class="truncate font-bold text-text-primary">{{ config('app.name') }}</h1>
            <p class="truncate text-xs text-text-secondary">{{ $variant === 'platform' ? __('app.platform_admin') : __('app.sales_system') }}</p>
        </div>
    </div>

    {{-- Navigation (scrollable) --}}
    <nav class="crm-sidebar-nav flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($items as $item)
            @php
                $childRoutes = collect($item['children'] ?? [])->pluck('route');
                $groupActive = $childRoutes->contains(fn ($route) => request()->routeIs($route))
                    || (isset($item['route']) && request()->routeIs($item['route']));
            @endphp
            @if (! empty($item['children']))
                <div>
                    <a href="{{ Route::has($item['route']) ? route($item['route'], ['locale' => $locale]) : '#' }}"
                       @class(['crm-sidebar-link', 'crm-sidebar-link-active' => $groupActive && ! $childRoutes->contains(fn ($route) => request()->routeIs($route))])>
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                    <div class="ms-4 mt-1 space-y-1 border-s border-slate-700/50 ps-3">
                        @foreach ($item['children'] as $child)
                            @php $childActive = request()->routeIs($child['route']) || ($child['route'] === 'app.roles' && request()->routeIs('app.roles.*')); @endphp
                            <a href="{{ Route::has($child['route']) ? route($child['route'], ['locale' => $locale]) : '#' }}"
                               @class(['crm-sidebar-link crm-sidebar-link-child', 'crm-sidebar-link-active' => $childActive])>
                                <span class="truncate">{{ $child['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                @php $active = request()->routeIs($item['route']); @endphp
                <a href="{{ Route::has($item['route']) ? route($item['route'], ['locale' => $locale]) : '#' }}"
                   @class(['crm-sidebar-link', 'crm-sidebar-link-active' => $active])>
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $item['icon'] }}" />
                    </svg>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    {{-- User footer --}}
    <div class="shrink-0 border-t border-slate-700/50 bg-sidebar p-4">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-secondary text-sm font-semibold text-white">{{ $initial }}</div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-text-primary">{{ $displayName }}</p>
                <p class="truncate text-xs text-text-secondary">{{ $displayEmail }}</p>
            </div>
        </div>
        @if ($sessionUser)
            <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}" class="mt-3">
                @csrf
                <button type="submit" class="crm-sidebar-logout">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    {{ __('auth.logout') }}
                </button>
            </form>
        @endif
    </div>
</aside>
