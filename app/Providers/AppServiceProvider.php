<?php

namespace App\Providers;

use App\Contracts\Billing\PaymentProviderContract;
use App\Contracts\WhatsApp\WhatsAppProviderContract;
use App\Services\Billing\SimulatedPaymentProvider;
use App\Services\WhatsApp\MetaCloudWhatsAppProvider;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
        $this->app->bind(WhatsAppProviderContract::class, MetaCloudWhatsAppProvider::class);
        $this->app->bind(PaymentProviderContract::class, SimulatedPaymentProvider::class);
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return Limit::perMinute(5)->by(strtolower($email).'|'.$request->ip());
        });
    }
}
