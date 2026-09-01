<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/dashboard', 'platform.dashboard.overview')->name('dashboard');
Route::view('/tenants', 'pages.placeholder', ['title' => 'Tenants'])->name('tenants');
Route::view('/plans', 'pages.placeholder', ['title' => 'Plans'])->name('plans');
