<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    // Jam buka gitcafe: setiap hari 10.00-23.00 WIB (product.md §4)
    $jam = now('Asia/Jakarta')->format('H:i');

    return view('welcome', [
        'menuPerKategori' => \App\Models\Menu::perKategori(),
        'buka' => $jam >= '10:00' && $jam < '23:00',
        'acaras' => \App\Models\Acara::mendatang()->take(4)->get(),
        // Hanya promo yang benar-benar dipakai kasir dan pesan meja (Promo::aktif), supaya yang dijanjikan sama dengan yang dihitung.
        'promo' => \App\Models\Promo::aktif(),
    ]);
})->name('home');

Route::get('/daftar-menu', fn () => view('menu-publik', ['menuPerKategori' => \App\Models\Menu::perKategori()]))->name('menu.publik');

// Pesan dari meja (QR per meja, bayar QRIS). URL bertanda tangan dari halaman admin "QR Meja".
Route::middleware('signed')->group(function () {
    Route::get('/meja/{meja}', [\App\Http\Controllers\PesanMejaController::class, 'show'])->name('pesan.show');
    Route::post('/meja/{meja}', [\App\Http\Controllers\PesanMejaController::class, 'store'])->middleware('throttle:10,1')->name('pesan.store');
    Route::get('/pesanan/{transaksi:kode_transaksi}', [\App\Http\Controllers\PesanMejaController::class, 'status'])->name('pesan.status');
});

Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = Auth::user();

    // Redirect berdasarkan role user
    if ($user && $user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    }

    // Kasir redirect ke halaman kasir
    if ($user && $user->hasRole('kasir')) {
        return redirect()->route('kasir.dashboard');
    }

    // Barista redirect ke halaman barista
    if ($user && $user->hasRole('barista')) {
        return redirect()->route('barista.dashboard');
    }

    // Semua staff (semua posisi) ke halaman absensi
    if ($user && $user->hasRole('staff')) {
        return redirect()->route('karyawan.dashboard');
    }

    // Legacy: Untuk role lama yang mungkin masih ada
    if ($user && $user->hasRole('karyawan')) {
        return redirect()->route('karyawan.dashboard');
    }    // Default dashboard untuk user tanpa role khusus
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});



Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [\App\Http\Controllers\DashboardController::class, 'admin'])->name('admin.dashboard');

    // Route untuk mengelola karyawan
    Route::resource('karyawan', \App\Http\Controllers\KaryawanController::class)->where(['karyawan' => '[0-9]+']);

    // Route untuk mengelola menu
    Route::resource('menu', \App\Http\Controllers\MenuController::class);

    // Route untuk mengelola kehadiran
    Route::resource('kehadiran', \App\Http\Controllers\KehadiranController::class);

    // Route untuk mengelola user
    Route::resource('users', \App\Http\Controllers\UserController::class);

    // Route untuk mengelola transaksi
    Route::resource('transaksi', \App\Http\Controllers\TransaksiController::class);
    Route::resource('promo', \App\Http\Controllers\PromoController::class)->except('show');
    Route::resource('acara', \App\Http\Controllers\AcaraController::class)->except('show');
    Route::get('/laporan', [\App\Http\Controllers\LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/admin/meja-qr', [\App\Http\Controllers\PesanMejaController::class, 'qr'])->name('meja.qr');
    Route::get('/admin/meja-qr/cetak/{meja?}', [\App\Http\Controllers\PesanMejaController::class, 'cetak'])->name('meja.cetak');
    Route::post('/admin/meja',[\App\Http\Controllers\PesanMejaController::class, 'simpanMeja'])->name('meja.store');
    Route::delete('/admin/meja/{meja}', [\App\Http\Controllers\PesanMejaController::class, 'hapusMeja'])->name('meja.destroy');

    // Route untuk kelola gaji berdasarkan posisi
    Route::resource('gaji', \App\Http\Controllers\GajiController::class);
    Route::get('/api/gaji/{posisi}', [\App\Http\Controllers\GajiController::class, 'getByPosisi'])->name('gaji.by-posisi');
});

// Kasir - Point of Sale system
Route::middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/kasir', [\App\Http\Controllers\KasirController::class, 'dashboard'])->name('kasir.dashboard');

    // Cart functionality
    Route::post('/kasir/cart/add', [\App\Http\Controllers\KasirController::class, 'addToCart'])->name('kasir.cart.add');
    Route::post('/kasir/cart/remove', [\App\Http\Controllers\KasirController::class, 'removeFromCart'])->name('kasir.cart.remove');
    Route::post('/kasir/cart/update', [\App\Http\Controllers\KasirController::class, 'updateCart'])->name('kasir.cart.update');
    Route::post('/kasir/cart/clear', [\App\Http\Controllers\KasirController::class, 'clearCart'])->name('kasir.cart.clear');
    Route::post('/kasir/checkout', [\App\Http\Controllers\KasirController::class, 'checkout'])->name('kasir.checkout');
    Route::post('/kasir/hitung', [\App\Http\Controllers\KasirController::class, 'hitung'])->name('kasir.hitung');
    Route::get('/kasir/pelanggan', [\App\Http\Controllers\KasirController::class, 'pelanggan'])->name('kasir.pelanggan');
    Route::get('/kasir/struk/{transaksi}', [\App\Http\Controllers\KasirController::class, 'struk'])->name('kasir.struk');
    Route::post('/kasir/meja/{transaksi}/lunas', [\App\Http\Controllers\KasirController::class, 'lunas'])->name('kasir.meja.lunas');
    Route::post('/kasir/meja/{transaksi}/batal', [\App\Http\Controllers\KasirController::class, 'batal'])->name('kasir.meja.batal');
});

// Barista - Sistem antrian dan pembuatan pesanan
Route::middleware(['auth', 'role:barista'])->group(function () {
    Route::get('/barista', [\App\Http\Controllers\BaristaController::class, 'dashboard'])->name('barista.dashboard');
    Route::post('/barista/orders/{id}/start', [\App\Http\Controllers\BaristaController::class, 'startOrder'])->name('barista.orders.start');
    Route::post('/barista/orders/{id}/complete', [\App\Http\Controllers\BaristaController::class, 'completeOrder'])->name('barista.orders.complete');
    Route::get('/barista/orders/{id}/details', [\App\Http\Controllers\BaristaController::class, 'getOrderDetails'])->name('barista.orders.details');
});

// Absensi untuk semua staff (semua posisi)
Route::middleware(['auth', 'role:staff|karyawan|kasir|barista'])->group(function () {
    // Absensi - halaman utama untuk semua staff
    Route::get('/absensi', [\App\Http\Controllers\KaryawanDashboardController::class, 'index'])->name('karyawan.dashboard');
    Route::post('/absensi', [\App\Http\Controllers\KaryawanDashboardController::class, 'absensi'])->name('karyawan.absensi');
    Route::get('/karyawan/profile', [\App\Http\Controllers\KaryawanDashboardController::class, 'profile'])->name('karyawan.profile');
    Route::get('/karyawan/riwayat-absensi', [\App\Http\Controllers\KaryawanDashboardController::class, 'riwayatAbsensi'])->name('karyawan.riwayat');
});

require __DIR__.'/auth.php';
