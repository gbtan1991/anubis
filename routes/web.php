<?php

use App\Http\Controllers\DashboardController;
use App\Livewire\AssetInventory;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::livewire('assets', AssetInventory::class)->name('assets.index');
});

require __DIR__.'/settings.php';
