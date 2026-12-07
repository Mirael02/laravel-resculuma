<?php

use App\Http\Controllers\Admin\PetugasController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Posko\PengungsiController;
use App\Http\Controllers\Posko\StokController;
use Illuminate\Support\Facades\Route;

// Halaman & Layanan Publik (Tanpa Login)
Route::get('/', function () {
    return view('public.index');
})->name('home');

// Rute Autentikasi & Pemulihan Kata Sandi Petugas
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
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

        // Manajemen Akun Petugas (Admin Posko)
        Route::get('/petugas', [PetugasController::class, 'index'])->name('petugas.index');
        Route::post('/petugas', [PetugasController::class, 'store'])->name('petugas.store');
        Route::patch('/petugas/{petugas}/penugasan', [PetugasController::class, 'updatePenugasan'])->name('petugas.penugasan');
        Route::patch('/petugas/{petugas}/toggle-status', [PetugasController::class, 'toggleStatus'])->name('petugas.toggle-status');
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