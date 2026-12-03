<?php

use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\ResolveWorkspace;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [WorkspaceController::class, 'dashboard'])
        ->middleware(ResolveWorkspace::class)
        ->name('dashboard');
    Route::post('workspaces/switch', [WorkspaceController::class, 'switch'])
        ->name('workspaces.switch');
});

require __DIR__.'/settings.php';
