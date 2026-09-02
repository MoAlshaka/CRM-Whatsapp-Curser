<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('platform');

        if (! $user || ! $user->is_active) {
            abort(403);
        }

        return $next($request);
    }
}
