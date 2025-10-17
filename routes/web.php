<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Halaman utama akan diarahkan ke login
Route::get('/', function () {
    return redirect()->route('login');
});

// ✅ PERUBAHAN UTAMA DI SINI
// Kita tambahkan middleware PreventBackHistory ke semua rute yang memerlukan login.
Route::middleware(['auth', \App\Http\Middleware\PreventBackHistory::class])->group(function () {
    
    // Rute bawaan Breeze
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Rute Aplikasi Kasir
    Route::resource('/stok', ProductController::class);
    Route::get('/transaksi', [TransactionController::class, 'index'])->name('transaksi.index');
    Route::post('/transaksi', [TransactionController::class, 'store'])->name('transaksi.store');
    Route::get('/transaksi/cari-produk', [TransactionController::class, 'searchProducts'])->name('transaksi.searchProducts');

});

require __DIR__.'/auth.php';