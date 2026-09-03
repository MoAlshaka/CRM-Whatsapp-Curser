<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest:web,platform')->group(function (): void {
    Route::livewire('/login', 'auth.login')->name('login');
    Route::livewire('/register', 'auth.register')->name('register');
    Route::livewire('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::livewire('/reset-password/{token}', 'auth.reset-password')->name('password.reset');
});

Route::post('/logout', function () {
    if (auth('platform')->check()) {
        auth('platform')->logout();
    }

    if (auth('web')->check()) {
        auth('web')->logout();
    }

    request()->session()->invalidate();
    request()->session()->regenerateToken();

    $locale = request()->route('locale') ?? app()->getLocale();

    return redirect()->route('login', ['locale' => $locale]);
})->name('logout');
