<?php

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

    Route::prefix('app')
        ->name('app.')
        ->middleware(['tenant.web.auth', 'tenant.scoped'])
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

    Route::middleware(['tenant.web.auth', 'tenant.scoped'])->group(function (): void {
        Illuminate\Support\Facades\Broadcast::routes();
    });
});
