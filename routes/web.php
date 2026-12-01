<?php

use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PakaianController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\SesiCobaController;
use Illuminate\Support\Facades\Route;

// Studio Try-On & Beranda
Route::get('/', [SesiCobaController::class, 'index'])->name('home');
Route::get('/sesi-coba', [SesiCobaController::class, 'index'])->name('sesi-coba.index');
Route::post('/sesi-coba', [SesiCobaController::class, 'store'])->name('sesi-coba.store');
Route::get('/sesi-coba/{sesiCoba}/download', [SesiCobaController::class, 'download'])->name('sesi-coba.download');
Route::patch('/sesi-coba/{sesiCoba}', [SesiCobaController::class, 'update'])->name('sesi-coba.update');
Route::delete('/sesi-coba/{sesiCoba}', [SesiCobaController::class, 'destroy'])->name('sesi-coba.destroy');

// Katalog Baju Marketplace
Route::get('/pakaian', [PakaianController::class, 'index'])->name('pakaian.index');
Route::post('/pakaian', [PakaianController::class, 'store'])->name('pakaian.store');

// Master Kategori
Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');

// Manajemen Pengguna
Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
Route::get('/pengguna/{id}', [PenggunaController::class, 'show'])->name('pengguna.show');
Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
