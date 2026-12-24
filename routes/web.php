<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\LocaleController;
use App\Livewire\Dashboard;
use App\Livewire\Messages;
use App\Livewire\Profile;
use App\Livewire\SystemStatus;
use App\Livewire\Tokens;
use Illuminate\Support\Facades\Route;

// Promena jezika (en | sr)
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])
    ->whereIn('locale', ['en', 'sr'])
    ->name('locale.switch');

// Javna tehnička dokumentacija za AI agente (bez lozinki i tokena)
Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/agents.md', [DocsController::class, 'markdown'])->name('docs.markdown');
Route::get('/docs/openapi.json', [DocsController::class, 'openapi'])->name('docs.openapi');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/messages', Messages::class)->name('messages');
    Route::get('/tokens', Tokens::class)->name('tokens');
    Route::get('/system', SystemStatus::class)->name('system');
    Route::get('/profile', Profile::class)->name('profile');
});
