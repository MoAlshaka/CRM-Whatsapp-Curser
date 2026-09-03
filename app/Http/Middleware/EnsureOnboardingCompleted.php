<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureOnboardingCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        $locale = $request->route('locale') ?? app()->getLocale();

        if (! $user?->is_tenant_owner || ! $user->tenant?->needsOnboarding()) {
            return $next($request);
        }

        if ($request->routeIs('app.onboarding')) {
            return $next($request);
        }

        return redirect()->route('app.onboarding', ['locale' => $locale]);
    }
}
