<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/dashboard', 'platform.dashboard.overview')->name('dashboard');
Route::livewire('/tenants', 'platform.tenants.index')->name('tenants');
Route::livewire('/tenants/{tenant}', 'platform.tenants.show')->name('tenants.show');
Route::livewire('/plans', 'platform.plans.index')->name('plans');
Route::livewire('/subscriptions', 'platform.subscriptions.index')->name('subscriptions');
Route::livewire('/invoices', 'platform.invoices.index')->name('invoices');
Route::livewire('/support', 'platform.support.index')->name('support');
