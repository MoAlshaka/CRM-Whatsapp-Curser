<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/dashboard', 'app.dashboard.overview')->name('dashboard');

// Sprint 2+ routes
Route::view('/inbox', 'pages.placeholder', ['title' => 'Inbox'])->name('inbox');
Route::view('/contacts', 'pages.placeholder', ['title' => 'Contacts'])->name('contacts');
Route::view('/orders', 'pages.placeholder', ['title' => 'Orders'])->name('orders');
