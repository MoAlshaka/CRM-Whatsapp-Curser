<?php

namespace App\Providers;

use App\Contracts\Billing\PaymentProviderContract;
use App\Contracts\WhatsApp\WhatsAppProviderContract;
use App\Events\LeadAssigned;
use App\Events\LeadCreated;
use App\Events\OrderCreated;
use App\Listeners\CreateFollowUpOnLeadCreated;
use App\Listeners\NotifyAssigneeOnLeadAssigned;
use App\Listeners\NotifyOrderTeamOnOrderCreated;
use App\Listeners\NotifyOwnerOnLeadCreated;
use App\Services\Billing\SimulatedPaymentProvider;
use App\Services\WhatsApp\MetaCloudWhatsAppProvider;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\AuthenticateTenantWebUser::class,
            \App\Http\Middleware\SetTenantContext::class,
            \App\Http\Middleware\EnsureEmailIsVerified::class,
            \App\Http\Middleware\EnsureOnboardingCompleted::class,
            \App\Http\Middleware\EnsureSubscriptionIsActive::class,
        ]);

        Gate::before(function ($user, string $ability): ?bool {
            if ($user instanceof User && $user->is_tenant_owner) {
                return true;
            }

            return null;
        });

        Event::listen(LeadCreated::class, CreateFollowUpOnLeadCreated::class);
        Event::listen(LeadCreated::class, NotifyOwnerOnLeadCreated::class);
        Event::listen(LeadAssigned::class, NotifyAssigneeOnLeadAssigned::class);
        Event::listen(OrderCreated::class, NotifyOrderTeamOnOrderCreated::class);

        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            return URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                [
                    'locale' => app()->getLocale(),
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );
        });

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return Limit::perMinute(5)->by(strtolower($email).'|'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            $limit = max(1, (int) config('monitoring.api_rate_limit', 60));

            return Limit::perMinute($limit)->by(
                $request->user()?->id ?: $request->ip()
            );
        });
    }
}
