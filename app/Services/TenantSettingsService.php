<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantSetting;
use Illuminate\Support\Facades\Cache;

final class TenantSettingsService
{
    private const CACHE_TTL_SECONDS = 300;

    public function forTenant(Tenant $tenant): TenantSetting
    {
        $settingsId = Cache::remember(
            $this->cacheKey($tenant->id),
            self::CACHE_TTL_SECONDS,
            fn () => $tenant->settings()->firstOrFail()->getKey()
        );

        return TenantSetting::query()->findOrFail($settingsId);
    }

    public function currency(Tenant $tenant): string
    {
        return $this->forTenant($tenant)->currency;
    }

    public function formatMoney(Tenant $tenant, float|int|string $amount): string
    {
        $settings = $this->forTenant($tenant);
        $formatted = number_format(
            (float) $amount,
            $settings->currency_decimal_places,
            '.',
            ','
        );

        return "{$formatted} {$settings->currency}";
    }

    public function clearCache(int $tenantId): void
    {
        Cache::forget($this->cacheKey($tenantId));
    }

    private function cacheKey(int $tenantId): string
    {
        return "tenant_settings:{$tenantId}";
    }
}
