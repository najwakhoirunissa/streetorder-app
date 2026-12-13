<?php

use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\AkunController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\MejaController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\VarianController;
use App\Http\Middleware\CekPeran;

// ---------- Pelanggan ----------
Route::get('/', [MenuController::class, 'index']);
Route::get('/meja/{token}', [MenuController::class, 'meja']);
Route::get('/menu/{id}', [MenuController::class, 'detail']);

Route::get('/keranjang', [KeranjangController::class, 'index']);
Route::post('/keranjang/tambah/{id}', [KeranjangController::class, 'tambah']);
Route::post('/keranjang/ubah/{id}', [KeranjangController::class, 'ubah']);
Route::post('/keranjang/hapus/{id}', [KeranjangController::class, 'hapus']);

Route::get('/checkout', [PesananController::class, 'checkout']);
Route::post('/checkout', [PesananController::class, 'simpan']);
Route::get('/pesanan/{nomor}', [PesananController::class, 'status']);
Route::get('/pesanan/{nomor}/status', [PesananController::class, 'statusJson']);
Route::post('/pesanan/{nomor}/qris', [PembayaranController::class, 'qris']);
Route::post('/midtrans/notifikasi', [PembayaranController::class, 'notifikasi']);

// ---------- Login ----------
Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout']);

// ---------- Kasir (wajib login) ----------
Route::middleware(CekPeran::class . ':kasir,admin')->group(function () {
    Route::get('/kasir', [KasirController::class, 'dashboard']);
    Route::get('/kasir/daftar', [KasirController::class, 'daftar']);
    Route::get('/kasir/riwayat', [KasirController::class, 'riwayat']);
    Route::get('/kasir/pesanan/{id}/struk', [KasirController::class, 'struk']);
    Route::post('/kasir/pesanan/{id}/lunas', [KasirController::class, 'lunas']);
    Route::post('/kasir/pesanan/{id}/status', [KasirController::class, 'ubahStatus']);
    Route::post('/kasir/pesanan/{id}/batal', [KasirController::class, 'batal']);
});

// ---------- Admin (hanya peran admin) ----------
Route::middleware(CekPeran::class . ':admin')->prefix('admin')->group(function () {
    Route::get('/', function () { return redirect('/admin/menu'); });

    Route::get('/menu', [AdminController::class, 'menuIndex']);
    Route::get('/menu/buat', [AdminController::class, 'menuBuat']);
    Route::post('/menu', [AdminController::class, 'menuSimpan']);
    Route::get('/menu/{id}/ubah', [AdminController::class, 'menuUbah']);
    Route::post('/menu/{id}', [AdminController::class, 'menuPerbarui']);
    Route::post('/menu/{id}/status', [AdminController::class, 'menuStatus']);
    Route::post('/menu/{id}/hapus', [AdminController::class, 'menuHapus']);

    Route::get('/menu/{id}/varian', [VarianController::class, 'index']);
    Route::post('/menu/{id}/varian', [VarianController::class, 'simpan']);
    Route::post('/menu/{id}/varian/{vid}', [VarianController::class, 'perbarui']);
    Route::post('/menu/{id}/varian/{vid}/hapus', [VarianController::class, 'hapus']);

    Route::get('/kategori', [AdminController::class, 'kategoriIndex']);
    Route::post('/kategori', [AdminController::class, 'kategoriSimpan']);
    Route::post('/kategori/{id}', [AdminController::class, 'kategoriPerbarui']);
    Route::post('/kategori/{id}/hapus', [AdminController::class, 'kategoriHapus']);

    Route::get('/meja', [MejaController::class, 'index']);
    Route::get('/meja/cetak', [MejaController::class, 'cetak']);
    Route::post('/meja', [MejaController::class, 'simpan']);
    Route::get('/meja/{id}/unduh', [MejaController::class, 'unduh']);
    Route::post('/meja/{id}/token', [MejaController::class, 'tokenBaru']);
    Route::post('/meja/{id}/hapus', [MejaController::class, 'hapus']);

    Route::get('/laporan', [LaporanController::class, 'index']);
    Route::get('/akun', [AkunController::class, 'index']);
    Route::post('/akun', [AkunController::class, 'simpan']);
    Route::post('/akun/{id}/password', [AkunController::class, 'resetPassword']);
    Route::post('/akun/{id}/status', [AkunController::class, 'ubahStatus']);
});