<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

use App\Livewire\Chat; // Pastikan untuk mengimport class Livewire Anda di atas

Route::get('chat', Chat::class)
    ->middleware(['auth'])
    ->name('chat');

require __DIR__ . '/auth.php';
