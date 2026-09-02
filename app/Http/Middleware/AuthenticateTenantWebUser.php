<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateTenantWebUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale') ?? app()->getLocale();

        if ($request->user('platform')) {
            return redirect()->route('platform.dashboard', ['locale' => $locale]);
        }

        if (! $request->user('web')) {
            return redirect()->route('login', ['locale' => $locale]);
        }

        if (! $request->user('web')->tenant_id) {
            abort(403);
        }

        if ($request->user('web')->tenant?->status === 'suspended') {
            auth('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login', [
                'locale' => $locale,
            ])->withErrors(['email' => __('auth.tenant_suspended')]);
        }

        return $next($request);
    }
}
