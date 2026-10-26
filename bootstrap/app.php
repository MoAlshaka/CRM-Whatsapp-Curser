<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request) {
            return route('login', [
                'locale' => $request->route('locale') ?? app()->getLocale(),
            ]);
        });

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->alias([
            'setLocale' => \App\Http\Middleware\SetLocale::class,
            'localize' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes::class,
            'localizationRedirect' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            'localeCookieRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect::class,
            'localeViewPath' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'tenant.web.auth' => \App\Http\Middleware\AuthenticateTenantWebUser::class,
            'tenant.scoped' => \App\Http\Middleware\SetTenantContext::class,
            'platform.auth' => \App\Http\Middleware\EnsurePlatformUser::class,
            'tenant.api' => \App\Http\Middleware\SetTenantFromAuthenticatedUser::class,
            'onboarding' => \App\Http\Middleware\EnsureOnboardingCompleted::class,
            'subscription.active' => \App\Http\Middleware\EnsureSubscriptionIsActive::class,
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
