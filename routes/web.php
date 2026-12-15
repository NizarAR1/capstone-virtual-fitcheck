<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PakaianController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\SesiCobaController;
use Illuminate\Support\Facades\Route;

// Autentikasi Pengguna (Daftar + Upload Foto Badan, Login, Logout)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [SesiCobaController::class, 'index']);
    Route::get('/sesi-coba', [SesiCobaController::class, 'index']);
    Route::post('/sesi-coba', [SesiCobaController::class, 'store']);

    Route::get('/profil', [AuthController::class, 'showProfile']);
    Route::post('/profil', [AuthController::class, 'updateProfile']);

    Route::get('/pengguna', [PenggunaController::class, 'index']);
    Route::get('/pengguna/{id}', [PenggunaController::class, 'show']);
    Route::post('/pengguna', [PenggunaController::class, 'store']);

    Route::get('/kategori', [KategoriController::class, 'index']);
    Route::post('/kategori', [KategoriController::class, 'store']);

    Route::get('/pakaian', [PakaianController::class, 'index']);
    Route::post('/pakaian', [PakaianController::class, 'store']);
});
