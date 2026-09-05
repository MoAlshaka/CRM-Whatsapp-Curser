<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/dashboard', 'platform.dashboard.overview')->name('dashboard');
Route::livewire('/tenants', 'platform.tenants.index')->name('tenants');
Route::livewire('/tenants/{tenant}', 'platform.tenants.show')->name('tenants.show');
Route::livewire('/plans', 'platform.plans.index')->name('plans');
Route::livewire('/subscriptions', 'platform.subscriptions.index')->name('subscriptions');
Route::livewire('/invoices', 'platform.invoices.index')->name('invoices');
Route::livewire('/usage', 'platform.usage.index')->name('usage');
Route::livewire('/system/logs', 'platform.system.logs')->name('system.logs');
Route::livewire('/system/failed-jobs', 'platform.system.failed-jobs')->name('system.failed-jobs');
Route::livewire('/channels', 'platform.channels.index')->name('channels');
Route::livewire('/users', 'platform.users.index')->name('users');
Route::livewire('/support', 'platform.support.index')->name('support');
