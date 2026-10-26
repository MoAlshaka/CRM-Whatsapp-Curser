<?php

namespace App\Http\Middleware;

use App\Services\Billing\SubscriptionAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSubscriptionIsActive
{
    public function __construct(private readonly SubscriptionAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('app.billing', 'app.billing.payment.return')) {
            return $next($request);
        }

        $user = $request->user('web');
        $tenant = $user?->tenant;

        if (! $tenant || $this->access->allows($tenant)) {
            return $next($request);
        }

        $locale = $request->route('locale') ?? app()->getLocale();

        return redirect()
            ->route('app.billing', ['locale' => $locale])
            ->with('billing_notice', __('billing.subscription_required'));
    }
}
