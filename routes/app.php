<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/dashboard', 'app.dashboard.overview')->name('dashboard');
Route::livewire('/contacts', 'app.contacts.index')->name('contacts');
Route::livewire('/contacts/{contact}', 'app.contacts.show')->name('contacts.show');
Route::livewire('/leads', 'app.leads.board')->name('leads');

Route::livewire('/inbox', 'app.inbox.index')->name('inbox');
Route::livewire('/orders', 'app.orders.index')->name('orders');
Route::livewire('/products', 'app.products.index')->name('products');
Route::livewire('/billing', 'app.billing.index')->name('billing');
Route::get('/billing/payment/{payment}/return', [\App\Http\Controllers\App\BillingPaymentController::class, 'return'])
    ->name('billing.payment.return');
Route::livewire('/team', 'app.team.index')->name('team');
Route::livewire('/reports', 'app.reports.index')->name('reports');
Route::livewire('/support', 'app.support.index')->name('support');
Route::livewire('/settings', 'app.settings.index')->name('settings');
