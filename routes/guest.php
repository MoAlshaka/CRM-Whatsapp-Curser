<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/login', 'auth.login')->name('login');
Route::view('/register', 'pages.register')->name('register');
