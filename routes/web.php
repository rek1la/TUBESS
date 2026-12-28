<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Kelola\PesananController as KelolaPesanan;
use App\Http\Controllers\Owner\CategoryController;
use App\Http\Controllers\Owner\DailyMenuController;
use App\Http\Controllers\Owner\LaporanController;
use App\Http\Controllers\Owner\Master\PaymentMethodController;
use App\Http\Controllers\Owner\Master\PelangganController;
use App\Http\Controllers\Owner\Master\StafController;
use App\Http\Controllers\Owner\PengaturanController;
use App\Http\Controllers\Owner\MenuController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboard;
use App\Http\Controllers\Pelanggan\CheckoutController;
use App\Http\Controllers\Pelanggan\DashboardController as PelangganDashboard;
use App\Http\Controllers\Pelanggan\KeranjangController;
use App\Http\Controllers\Pelanggan\PesanController;
use App\Http\Controllers\Pelanggan\PesananController;
use App\Http\Controllers\Pelanggan\PreOrderController;
use App\Http\Controllers\Staf\DashboardController as StafDashboard;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Hanya untuk yang BELUM login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1'); // maks 5 percobaan/menit
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
});

// Untuk yang SUDAH login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AuthController::class, 'redirectDashboard'])->name('dashboard');

    // Kelola pesanan: dipakai staf dan owner
    Route::middleware('role:owner,staf')->prefix('kelola')->name('kelola.')->group(function () {
        Route::get('/pesanan', [KelolaPesanan::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{order}', [KelolaPesanan::class, 'show'])->name('pesanan.show');
        Route::patch('/pesanan/{order}/ongkir', [KelolaPesanan::class, 'ongkir'])->name('pesanan.ongkir');
        Route::patch('/pesanan/{order}/status', [KelolaPesanan::class, 'status'])->name('pesanan.status');
        Route::patch('/pesanan/{order}/pembayaran', [KelolaPesanan::class, 'pembayaran'])->name('pesanan.pembayaran');
        Route::get('/antar', [KelolaPesanan::class, 'antar'])->name('antar');
    });

    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('/dashboard', OwnerDashboard::class)->name('dashboard');

        // Histori menu: index, create, store, edit, update, destroy
        Route::resource('menus', MenuController::class)->except('show');
        Route::patch('/menus/{menu}/toggle', [MenuController::class, 'toggle'])->name('menus.toggle');

        // Menu harian: pilih menu dari histori untuk tanggal tertentu
        Route::get('/menu-harian', [DailyMenuController::class, 'index'])->name('daily-menus.index');
        Route::put('/menu-harian', [DailyMenuController::class, 'update'])->name('daily-menus.update');
        Route::post('/menu-harian/salin', [DailyMenuController::class, 'copy'])->name('daily-menus.copy');

        // Laporan penjualan + export
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/csv', [LaporanController::class, 'csv'])->name('laporan.csv');
        Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');

        // Data master
        Route::prefix('master')->name('master.')->group(function () {
            Route::resource('pembayaran', PaymentMethodController::class)->except('show')
                ->parameters(['pembayaran' => 'pembayaran']);
            Route::resource('staf', StafController::class)->except('show')->parameters(['staf' => 'staf']);
            Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
            Route::get('/pelanggan/{pelanggan}/edit', [PelangganController::class, 'edit'])->name('pelanggan.edit');
            Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
            Route::patch('/pelanggan/{pelanggan}/toggle', [PelangganController::class, 'toggle'])->name('pelanggan.toggle');
        });

        // Pengaturan toko
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');

        // Kategori menu (tambah langsung di halaman daftar)
        Route::resource('categories', CategoryController::class)->except(['show', 'create']);
    });

    Route::middleware('role:staf')->prefix('staf')->name('staf.')->group(function () {
        Route::get('/dashboard', StafDashboard::class)->name('dashboard');
    });

    Route::middleware('role:pelanggan')->prefix('pelanggan')->name('pelanggan.')->group(function () {
        Route::get('/dashboard', PelangganDashboard::class)->name('dashboard');

        // Pesan menu hari ini
        Route::get('/pesan', [PesanController::class, 'index'])->name('pesan.index');
        Route::post('/pesan', [PesanController::class, 'tambah'])->name('pesan.tambah');

        // Keranjang
        Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
        Route::patch('/keranjang/{kunci}', [KeranjangController::class, 'update'])->name('keranjang.update');
        Route::delete('/keranjang/{kunci}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');

        // Checkout
        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        // Pre-order (keranjang terpisah, untuk 3–14 hari ke depan)
        Route::get('/pre-order', [PreOrderController::class, 'index'])->name('preorder.index');
        Route::post('/pre-order', [PreOrderController::class, 'tambah'])->name('preorder.tambah');
        Route::get('/pre-order/keranjang', [PreOrderController::class, 'keranjang'])->name('preorder.keranjang');
        Route::patch('/pre-order/keranjang/{kunci}', [PreOrderController::class, 'ubah'])->name('preorder.keranjang.update');
        Route::delete('/pre-order/keranjang/{kunci}', [PreOrderController::class, 'hapus'])->name('preorder.keranjang.destroy');
        Route::get('/pre-order/checkout', [CheckoutController::class, 'createPreOrder'])->name('preorder.checkout.create');
        Route::post('/pre-order/checkout', [CheckoutController::class, 'storePreOrder'])->name('preorder.checkout.store');

        // Pesanan saya
        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{order}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::patch('/pesanan/{order}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
        Route::post('/pesanan/{order}/bukti', [PesananController::class, 'bukti'])->name('pesanan.bukti');
    });
});
