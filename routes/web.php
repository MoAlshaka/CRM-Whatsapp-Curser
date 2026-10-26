<?php

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $locale = config('app.locale', 'ar');

    return redirect("/{$locale}/login");
});

Route::group([
    'prefix' => '{locale}',
    'where' => ['locale' => 'ar|en'],
    'middleware' => ['setLocale', 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath'],
], function (): void {
    Route::pattern('locale', 'ar|en');

    require __DIR__.'/guest.php';

    Route::middleware(['tenant.web.auth'])->group(function (): void {
        Route::livewire('/email/verify', 'auth.verify-email')->name('verification.notice');

        Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
            $request->fulfill();

            $locale = $request->route('locale') ?? app()->getLocale();
            $user = $request->user();

            if ($user?->is_tenant_owner && $user->tenant?->needsOnboarding()) {
                return redirect()->route('app.onboarding', ['locale' => $locale]);
            }

            return redirect()->route('app.dashboard', ['locale' => $locale]);
        })->middleware(['signed'])->name('verification.verify');

        Route::post('/email/verification-notification', function (Request $request) {
            $request->user()->sendEmailVerificationNotification();

            return back()->with('status', 'verification-link-sent');
        })->middleware(['throttle:6,1'])->name('verification.send');
    });

    Route::prefix('app')
        ->name('app.')
        ->middleware(['tenant.web.auth', 'tenant.scoped', 'verified', 'subscription.active'])
        ->group(function (): void {
            Route::livewire('/onboarding', 'app.onboarding.wizard')->name('onboarding');

            Route::middleware('onboarding')->group(function (): void {
                require __DIR__.'/app.php';
            });
        });

    Route::prefix('platform')
        ->name('platform.')
        ->middleware(['auth:platform', 'platform.auth'])
        ->group(function (): void {
            require __DIR__.'/platform.php';
        });

    Route::middleware(['tenant.web.auth', 'tenant.scoped', 'verified'])->group(function (): void {
        Illuminate\Support\Facades\Broadcast::routes();
    });
});
