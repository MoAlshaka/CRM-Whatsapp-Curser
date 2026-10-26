<?php

use App\Models\Tenant;
use App\Support\TenantContext;

if (! function_exists('tenant')) {
    function tenant(): ?Tenant
    {
        return app(TenantContext::class)->get();
    }
}

if (! function_exists('tenant_id')) {
    function tenant_id(): ?int
    {
        return app(TenantContext::class)->id();
    }
}

if (! function_exists('current_tenant_id')) {
    function current_tenant_id(): ?int
    {
        if ($tenantId = tenant_id()) {
            return $tenantId;
        }

        $user = auth('web')->user();

        return $user instanceof \App\Models\User ? $user->tenant_id : null;
    }
}

if (! function_exists('set_tenant')) {
    function set_tenant(?Tenant $tenant): void
    {
        app(TenantContext::class)->set($tenant);

        if ($tenant) {
            setPermissionsTeamId($tenant->id);
        }
    }
}
