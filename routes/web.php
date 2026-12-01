<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AngsuranController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanPinjamanController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SimpananController;
use App\Http\Controllers\TransaksiSayaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LaporanAngsuranController;
use App\Http\Controllers\LaporanSimpananController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->middleware('auth');

// ---------------------------------------------------------------
// Semua akun yang sudah login (admin, pengurus, user)
// ---------------------------------------------------------------
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ---------------------------------------------------------------
// Admin dan Pengurus
// ---------------------------------------------------------------
Route::middleware(['auth', 'role:admin,pengurus'])->group(function () {
    // Data anggota
    Route::resource('anggota', AnggotaController::class)->parameters(['anggota' => 'anggota']);

    // Simpanan
    Route::resource('simpanan', SimpananController::class);
    Route::post('/simpanan/{simpanan}/verifikasi', [SimpananController::class, 'verifikasi'])->name('simpanan.verifikasi');
    Route::post('/simpanan/{simpanan}/tolak', [SimpananController::class, 'tolak'])->name('simpanan.tolak');

    // Pinjaman
    Route::resource('pinjaman', PinjamanController::class)->parameters(['pinjaman' => 'pinjaman']);
    Route::post('/pinjaman/{pinjaman}/approve', [PinjamanController::class, 'approve'])->name('pinjaman.approve');
    Route::post('/pinjaman/{pinjaman}/reject', [PinjamanController::class, 'reject'])->name('pinjaman.reject');
    Route::post('/pinjaman/{pinjaman}/disburse', [PinjamanController::class, 'disburse'])->name('pinjaman.disburse');
    Route::post('/pinjaman/{pinjaman}/cancel', [PinjamanController::class, 'cancel'])->name('pinjaman.cancel');

    // Angsuran
    Route::get('/angsuran', [AngsuranController::class, 'index'])->name('angsuran.index');
    Route::get('/angsuran/{angsuran}', [AngsuranController::class, 'show'])->name('angsuran.show');
    Route::post('/angsuran/{angsuran}/bayar', [AngsuranController::class, 'pay'])->name('angsuran.pay');

    // Laporan umum
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');

    // Laporan pinjaman, kartu angsuran, kwitansi
    Route::get('/laporan/pinjaman', [LaporanPinjamanController::class, 'index'])->name('laporan.pinjaman');
    Route::get('/laporan/pinjaman/pdf', [LaporanPinjamanController::class, 'pdf'])->name('laporan.pinjaman.pdf');
    Route::get('/laporan/kartu-angsuran/{pinjaman}', [LaporanPinjamanController::class, 'kartu'])->name('laporan.kartu');
    Route::get('/laporan/kwitansi/{pembayaran}', [LaporanPinjamanController::class, 'kwitansi'])->name('laporan.kwitansi');
});

    Route::get('/laporan/pinjaman/excel', [LaporanPinjamanController::class, 'excel'])->name('laporan.pinjaman.excel');

    // Laporan simpanan
    Route::get('/laporan/simpanan', [LaporanSimpananController::class, 'index'])->name('laporan.simpanan');
    Route::get('/laporan/simpanan/pdf', [LaporanSimpananController::class, 'pdf'])->name('laporan.simpanan.pdf');
    Route::get('/laporan/simpanan/excel', [LaporanSimpananController::class, 'excel'])->name('laporan.simpanan.excel');

    // Laporan angsuran
    Route::get('/laporan/angsuran', [LaporanAngsuranController::class, 'index'])->name('laporan.angsuran');
    Route::get('/laporan/angsuran/pdf', [LaporanAngsuranController::class, 'pdf'])->name('laporan.angsuran.pdf');
    Route::get('/laporan/angsuran/excel', [LaporanAngsuranController::class, 'excel'])->name('laporan.angsuran.excel');

// ---------------------------------------------------------------
// Admin saja
// ---------------------------------------------------------------
// ---------------------------------------------------------------
// User (anggota): hanya data milik sendiri
// ---------------------------------------------------------------
Route::middleware(['auth', 'role:user'])
    ->prefix('transaksi-saya')
    ->name('transaksi.')
    ->controller(TransaksiSayaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('saya');
        Route::get('/pinjaman/{pinjaman}', 'pinjaman')->name('pinjaman');
        Route::get('/kartu-angsuran/{pinjaman}', 'kartu')->name('kartu');
        Route::get('/kwitansi/{pembayaran}', 'kwitansi')->name('kwitansi');
    });
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('users', UserController::class);
});

require __DIR__.'/auth.php';