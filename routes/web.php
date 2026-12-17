<?php

use App\Http\Controllers\Admin\PetugasController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LaporanWargaController as AdminLaporanWargaController;
use App\Http\Controllers\Admin\PoskoController as AdminPoskoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Posko\PengajuanPoskoController;
use App\Http\Controllers\Posko\DashboardController as PoskoDashboardController;
use App\Http\Controllers\PoskoStatusController;
use App\Http\Controllers\PublicPoskoController;
use App\Http\Controllers\LaporanWargaController;
use App\Http\Controllers\AuditPublikController;
use App\Http\Controllers\Posko\RekapitulasiExportController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\Posko\PengungsiController;
use App\Http\Controllers\Posko\StokController;
use App\Http\Controllers\Admin\KategoriLogistikController;
use App\Http\Controllers\Admin\LogistikItemController;
use App\Http\Controllers\Posko\TransaksiLogistikController;
use App\Http\Controllers\Admin\RequestLogistikController as AdminRequestLogistikController;
use App\Http\Controllers\Admin\RedistribusiLogistikController;
use App\Http\Controllers\Posko\RequestLogistikController as PoskoRequestLogistikController;
use Illuminate\Support\Facades\Route;

// Halaman & Layanan Publik (Tanpa Login)
Route::get('/', [PublicPoskoController::class, 'index'])->name('home');
Route::get('/audit-publik', [AuditPublikController::class, 'index'])->name('audit-publik.index');
Route::get('/laporan-warga', [LaporanWargaController::class, 'create'])->name('laporan-warga.create');
Route::post('/laporan-warga', [LaporanWargaController::class, 'store'])->middleware('throttle:5,1')->name('laporan-warga.store');
Route::get('/webhooks/meta/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('webhooks.meta.whatsapp.verify');
Route::post('/webhooks/meta/whatsapp', [WhatsAppWebhookController::class, 'receive'])->name('webhooks.meta.whatsapp.receive');

// Rute Autentikasi & Pemulihan Kata Sandi Petugas
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Panel Super Admin BPBD
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Verifikasi laporan warga
        Route::get('/laporan-warga', [AdminLaporanWargaController::class, 'index'])->name('laporan-warga.index');
        Route::get('/laporan-warga/{laporanWarga}/foto', [AdminLaporanWargaController::class, 'downloadPhoto'])->name('laporan-warga.foto');
        Route::patch('/laporan-warga/{laporanWarga}/penugasan', [AdminLaporanWargaController::class, 'assignPosko'])->name('laporan-warga.penugasan');
        Route::patch('/laporan-warga/{laporanWarga}/status', [AdminLaporanWargaController::class, 'updateStatus'])->name('laporan-warga.status');

        // Manajemen Posko dan verifikasi pengajuan
        Route::get('/posko', [AdminPoskoController::class, 'index'])->name('posko.index');
        Route::get('/posko/create', [AdminPoskoController::class, 'create'])->name('posko.create');
        Route::post('/posko', [AdminPoskoController::class, 'store'])->name('posko.store');
        Route::get('/posko/{posko}/edit', [AdminPoskoController::class, 'edit'])->name('posko.edit');
        Route::put('/posko/{posko}', [AdminPoskoController::class, 'update'])->name('posko.update');
        Route::delete('/posko/{posko}', [AdminPoskoController::class, 'destroy'])->name('posko.destroy');
        Route::patch('/posko/{posko}/setujui', [AdminPoskoController::class, 'setujui'])->name('posko.setujui');
        Route::patch('/posko/{posko}/tolak', [AdminPoskoController::class, 'tolak'])->name('posko.tolak');
        Route::patch('/posko/{posko}/status', [PoskoStatusController::class, 'update'])->name('posko.status');

        // Manajemen Akun Petugas (Admin Posko)
        Route::get('/petugas', [PetugasController::class, 'index'])->name('petugas.index');
        Route::post('/petugas', [PetugasController::class, 'store'])->name('petugas.store');
        Route::patch('/petugas/{petugas}/penugasan', [PetugasController::class, 'updatePenugasan'])->name('petugas.penugasan');
        Route::patch('/petugas/{petugas}/toggle-status', [PetugasController::class, 'toggleStatus'])->name('petugas.toggle-status');

        // Kelola Kategori & Jenis Barang Logistik
        Route::resource('kategori-logistik', KategoriLogistikController::class)
            ->except(['create', 'show', 'edit']);
        Route::resource('logistik-items', LogistikItemController::class)
            ->except(['create', 'show', 'edit']);

        Route::get('/request-logistik', [AdminRequestLogistikController::class, 'index'])
            ->name('request-logistik.index');
        Route::patch('/request-logistik/{logistikRequest}/proses', [AdminRequestLogistikController::class, 'proses'])
            ->name('request-logistik.proses');

        Route::get('/redistribusi-logistik', [RedistribusiLogistikController::class, 'index'])
            ->name('redistribusi-logistik.index');
        Route::post('/redistribusi-logistik', [RedistribusiLogistikController::class, 'jalankan'])
            ->name('redistribusi-logistik.jalankan');
    });

// Panel Admin Posko
Route::middleware(['auth', 'role:admin_posko'])
    ->prefix('posko')
    ->name('posko.')
    ->group(function () {
        Route::get('/dashboard', [PoskoDashboardController::class, 'index'])->name('dashboard');

        // Pengajuan hanya untuk akun Admin Posko yang belum memiliki penugasan
        Route::get('/pengajuan', [PengajuanPoskoController::class, 'create'])->name('pengajuan.create');
        Route::post('/pengajuan', [PengajuanPoskoController::class, 'store'])->name('pengajuan.store');

        Route::patch('/status-piket', [PetugasController::class, 'toggleOwnDuty'])->name('status-piket');
        Route::patch('/notifikasi-whatsapp', [PetugasController::class, 'updateWhatsAppPreference'])->name('notifikasi-whatsapp');

        // Operasional hanya dapat diakses setelah akun terhubung dengan Posko
        Route::middleware('posko.assigned')->group(function () {
            Route::patch('/status-operasional/{posko}', [PoskoStatusController::class, 'update'])->name('status-operasional');
            Route::resource('stok', StokController::class)->except(['show']);
            Route::get('/export/rekapitulasi/excel', [RekapitulasiExportController::class, 'excel'])->name('export.rekapitulasi.excel');
            Route::get('/export/rekapitulasi/pdf', [RekapitulasiExportController::class, 'pdf'])->name('export.rekapitulasi.pdf');
            Route::post('/stok/transaksi/masuk', [TransaksiLogistikController::class, 'storeInbound'])
                ->name('stok.inbound');
            Route::post('/stok/transaksi/keluar', [TransaksiLogistikController::class, 'storeOutbound'])
                ->name('stok.outbound');
            Route::resource('pengungsi', PengungsiController::class)->except(['show']);
            Route::post('/pengungsi/{pengungsi}/mutasi', [PengungsiController::class, 'mutasi'])->name('pengungsi.mutasi');

            Route::get('/request-logistik', [PoskoRequestLogistikController::class, 'index'])
                ->name('request-logistik.index');
            Route::post('/request-logistik', [PoskoRequestLogistikController::class, 'store'])
                ->name('request-logistik.store');
            Route::patch('/request-logistik/{logistikRequest}/terima', [PoskoRequestLogistikController::class, 'terima'])
                ->name('request-logistik.terima');
        });
    });
