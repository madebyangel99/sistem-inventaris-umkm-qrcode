<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Inventaris & Peringatan Stok Minimum (UMKM)
|--------------------------------------------------------------------------
| Kerangka rute frontend siap integrasi dengan Controller & Middleware Auth.
| Middleware yang disarankan untuk Backend:
| - guest: halaman login
| - auth: seluruh halaman internal
| - role:staf,admin -> area operasional staf
| - role:admin -> area khusus Admin/Pemilik (selain itu kembalikan 403)
*/

Route::get('/', fn () => redirect()->route('login'));

// Aktor Publik / Belum Login
Route::get('/login', fn () => view('auth.login'))->name('login');
Route::post('/login', fn () => redirect()->route('staf.dashboard'))->name('login.attempt');
Route::post('/logout', fn () => redirect()->route('login'))->name('logout');

// Halaman Error Otorisasi
Route::get('/403', fn () => response()->view('errors.403', [], 403))->name('errors.403');

// Area Staf Gudang / Kasir (dan dapat diakses juga oleh Admin)
Route::prefix('staf')->name('staf.')->group(function () {
    Route::get('/dashboard', fn () => view('staf.dashboard'))->name('dashboard');
});

Route::get('/catat-stok', fn () => view('stok.catat'))->name('stok.catat');
Route::get('/daftar-stok', fn () => view('stok.daftar'))->name('stok.daftar');

// Area Khusus Admin / Pemilik UMKM (Wajib dilindungi middleware role:admin -> 403 Forbidden)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', fn () => view('admin.dashboard'))->name('dashboard');
    Route::get('/restock', fn () => view('admin.restock'))->name('restock');
    Route::get('/barang', fn () => view('admin.barang'))->name('barang');
    Route::get('/transaksi', fn () => view('admin.transaksi'))->name('transaksi');
    Route::get('/users', fn () => view('admin.users'))->name('users');
});
