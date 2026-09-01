<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (is_string($locale) && LaravelLocalization::checkLocaleInSupportedLocales($locale)) {
            LaravelLocalization::setLocale($locale);
        }

        return $next($request);
    }
}
