<?php

use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\BarangQrController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\TransaksiController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangDetailController;
use App\Http\Controllers\StafDashboardController;
use App\Http\Controllers\StokController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Inventaris & Peringatan Stok Minimum (StokKita UMKM)
|--------------------------------------------------------------------------
| Otorisasi Server-Side berbasis Peran:
| - guest            : Halaman Login (tanpa registrasi publik)
| - auth             : Seluruh halaman internal aplikasi
| - role:staf,admin  : Area operasional staf gudang & kasir
| - role:admin       : Area khusus Admin / Pemilik UMKM (selain itu 403)
*/

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'staf.dashboard');
    }

    return redirect()->route('login');
});

// Aktor Publik / Belum Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Halaman Error Otorisasi 403
Route::get('/403', fn () => response()->view('errors.403', [], 403))->name('errors.403');

// Area Operasional Staf Gudang / Kasir (dapat diakses Staf maupun Admin)
Route::middleware(['auth', 'role:staf,admin'])->group(function () {
    Route::prefix('staf')->name('staf.')->group(function () {
        Route::get('/dashboard', [StafDashboardController::class, 'index'])->name('dashboard');
    });

    Route::get('/catat-stok', [StokController::class, 'create'])->name('stok.catat');
    Route::post('/catat-stok', [StokController::class, 'store'])->name('stok.store');
    Route::get('/daftar-stok', [StokController::class, 'index'])->name('stok.daftar');

    // Halaman detail barang yang dituju oleh QR Code (wajib login Admin/Staf)
    Route::get('/barang/{barang}', [BarangDetailController::class, 'show'])->name('barang.show');
});

// Area Khusus Admin / Pemilik UMKM (Dilindungi middleware role:admin -> 403 Forbidden bagi Staf)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/restock', [AdminDashboardController::class, 'restock'])->name('restock');

    // CRUD Entitas 1: Data Master Barang (+ Label QR asli)
    Route::get('/barang', [BarangController::class, 'index'])->name('barang');
    Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
    Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
    Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');
    Route::get('/barang/{barang}/qr', [BarangQrController::class, 'svg'])->name('barang.qr');
    Route::get('/barang/{barang}/label', [BarangQrController::class, 'label'])->name('barang.label');

    // CRUD & Audit Entitas 2: Riwayat Transaksi Stok (+ Rollback Koreksi & CSV)
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi');
    Route::get('/transaksi/export-csv', [TransaksiController::class, 'exportCsv'])->name('transaksi.export');
    Route::patch('/transaksi/{transaksi}', [TransaksiController::class, 'update'])->name('transaksi.update');
    Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');

    // Manajemen Entitas 3: Akun Staf & Admin
    Route::get('/users', [UserController::class, 'index'])->name('users');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');

});
