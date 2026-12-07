<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Posko\PengungsiController;
use App\Http\Controllers\Posko\StokController;

// Halaman Publik
Route::get('/', function () {
    return view('public.index');
})->name('home');

// Rute Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Panel Super Admin BPBD
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return view('admin.dashboard');
        })->name('dashboard');
    });

// Panel Admin Posko
Route::middleware(['auth', 'role:admin_posko'])
    ->prefix('posko')
    ->name('posko.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return view('posko.dashboard');
        })->name('dashboard');

        Route::resource('stok', StokController::class)->except(['show']);
        Route::resource('pengungsi', PengungsiController::class)->except(['show']);
    });
