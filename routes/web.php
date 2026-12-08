<?php

use App\Http\Controllers\HeartbeatController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});
Route::post('/heartbeat', HeartbeatController::class)
    ->middleware('auth')
    ->name('heartbeat');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('factory', 'pages::factory')->name('factory');
});

require __DIR__.'/settings.php';
