<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetTenantFromAuthenticatedUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->tenant_id) {
            setPermissionsTeamId($user->tenant_id);

            if ($user->tenant) {
                set_tenant($user->tenant);
            }
        }

        return $next($request);
    }
}
