<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $locale = $request->route('locale') ?? app()->getLocale();

        if (Auth::guard('platform')->check()) {
            return redirect()->route('platform.dashboard', ['locale' => $locale]);
        }

        if (Auth::guard('web')->check()) {
            return redirect()->route('app.dashboard', ['locale' => $locale]);
        }

        return $next($request);
    }
}
