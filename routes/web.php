<?php

use App\Http\Controllers\KategoriMenuController;
use App\Http\Controllers\KategoriPengeluaranController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 1. RUTE PUBLIK (Guest / Tidak Perlu Login)
// =========================================================================
Route::get('/', function () {
    return view('welcome');
})->name('beranda');

Route::get('/home', fn () => redirect()->route('beranda'));

// Tampilan Menu Publik (Pengunjung/Guest dapat mengakses tanpa login)
Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');

// =========================================================================
// 2. RUTE DASAR TERAUTENTIKASI (Perlu Login)
// =========================================================================
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Alias admin.dashboard yang digunakan oleh AuthenticatedSessionController
    Route::get('/admin/dashboard', fn () => redirect()->route('dashboard'))->name('admin.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/send-email-otp', [ProfileController::class, 'sendEmailOtp'])->name('profile.send-email-otp');
    Route::put('/profile/email-otp', [ProfileController::class, 'updateEmailWithOtp'])->name('profile.email.otp');
    Route::post('/profile/send-otp', [ProfileController::class, 'sendOtp'])->name('profile.send-otp');
    Route::put('/profile/password-otp', [ProfileController::class, 'updatePasswordWithOtp'])->name('profile.password.otp');
});

// =========================================================================
// 3A. RUTE STAF OPERASIONAL (Kasir, Pemilik, & Super Admin)
// =========================================================================
Route::middleware(['auth', 'role:kasir,pemilik,super_admin'])->group(function () {
    // Pengelolaan Katalog Menu & Toggle Stok Tersedia/Habis
    Route::patch('menu/{menu}/toggle-status', [MenuController::class, 'toggleStatus'])->name('menu.toggle-status');
    Route::resource('menu', MenuController::class)->except(['index', 'show']);
});

// =========================================================================
// 3B. RUTE KHUSUS PEMILIK & SUPER ADMIN (Middleware: role:pemilik,super_admin)
// =========================================================================
Route::middleware(['auth', 'role:pemilik,super_admin'])->group(function () {
    // Master Kategori Menu & Kategori Catat Pengeluaran
    Route::resource('kategori-menu', KategoriMenuController::class)->except(['show']);
    Route::patch('kategori-pengeluaran/{kategori_pengeluaran}/toggle-status', [KategoriPengeluaranController::class, 'toggleStatus'])->name('kategori-pengeluaran.toggle-status');
    Route::resource('kategori-pengeluaran', KategoriPengeluaranController::class)->except(['index', 'show']);

    // Modul Laporan & Arus Kas Keuangan
    Route::get('/keuangan', [\App\Http\Controllers\KeuanganController::class, 'index'])->name('keuangan.index');
});

// =========================================================================
// 4. RUTE KHUSUS SUPER ADMIN (Middleware: role:super_admin)
// =========================================================================
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    // CMS Konten Web (Beranda & Menu Favorit)
    Route::get('/cms', [\App\Http\Controllers\CmsController::class, 'index'])->name('cms.index');
    Route::put('/cms', [\App\Http\Controllers\CmsController::class, 'update'])->name('cms.update');

    // Master Data Lanjutan & Pengaturan QRIS Kasir
    Route::get('/master-data', function () {
        return redirect()->route('kategori-menu.index');
    })->name('master-data.index');
    Route::post('/master-data/qris', [\App\Http\Controllers\KategoriMenuController::class, 'updateQris'])->name('master-data.qris.update');

    // Kelola Akun & Hak Akses Pengguna
    Route::get('/kelola-akun', [\App\Http\Controllers\KelolaAkunController::class, 'index'])->name('kelola-akun.index');
    Route::post('/kelola-akun', [\App\Http\Controllers\KelolaAkunController::class, 'store'])->name('kelola-akun.store');
    Route::patch('/kelola-akun/{user}/approve', [\App\Http\Controllers\KelolaAkunController::class, 'approve'])->name('kelola-akun.approve');
    Route::delete('/kelola-akun/{user}/reject', [\App\Http\Controllers\KelolaAkunController::class, 'reject'])->name('kelola-akun.reject');
    Route::put('/kelola-akun/{user}', [\App\Http\Controllers\KelolaAkunController::class, 'update'])->name('kelola-akun.update');
    Route::patch('/kelola-akun/{user}/deactivate', [\App\Http\Controllers\KelolaAkunController::class, 'deactivate'])->name('kelola-akun.deactivate');
    Route::patch('/kelola-akun/{user}/restore', [\App\Http\Controllers\KelolaAkunController::class, 'restore'])->name('kelola-akun.restore');
});

require __DIR__.'/katering.php';
require __DIR__.'/kasir.php';
require __DIR__.'/riwayat.php';
require __DIR__.'/finance.php';
require __DIR__.'/auth.php';
