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

    Route::prefix('app')->name('app.')->group(function (): void {
        require __DIR__.'/app.php';
    });

    Route::prefix('platform')->name('platform.')->group(function (): void {
        require __DIR__.'/platform.php';
    });
});
