<?php

use App\Http\Controllers\Admin\KasirController;
use Illuminate\Support\Facades\Route;

// Modul Kasir (POS) — dilindungi auth dan role penjual (Admin/Pengelola) & super_admin (Super Admin)
Route::middleware(['auth', 'role:penjual,super_admin'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/', [KasirController::class, 'index'])->name('index');
    Route::get('/state', [KasirController::class, 'state'])->name('state');
    Route::post('/orders', [KasirController::class, 'createDraft'])->name('orders.store');
    Route::patch('/orders/{posOrder}', [KasirController::class, 'updateDraft'])->name('orders.update');
    Route::put('/orders/{posOrder}/items', [KasirController::class, 'syncItems'])->name('orders.items');
    Route::delete('/orders/{posOrder}/items', [KasirController::class, 'clearItems'])->name('orders.clear');
    Route::patch('/orders/{posOrder}/discount', [KasirController::class, 'applyDiscount'])->name('orders.discount');
    Route::patch('/orders/{posOrder}/pending', [KasirController::class, 'markPending'])->name('orders.pending');
    Route::patch('/orders/{posOrder}/resume', [KasirController::class, 'resumePending'])->name('orders.resume');
    Route::patch('/orders/{posOrder}/cancel', [KasirController::class, 'cancelOrder'])->name('orders.cancel');
    Route::post('/orders/{posOrder}/pay', [KasirController::class, 'payCash'])->name('orders.pay');
    Route::post('/orders/{posOrder}/void', [KasirController::class, 'voidOrder'])->name('orders.void');
    Route::get('/orders/{posOrder}/receipt', [KasirController::class, 'receipt'])->name('orders.receipt');
});
