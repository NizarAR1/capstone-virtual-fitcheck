<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PakaianController;
use App\Http\Controllers\SesiCobaController;

Route::get('/', [SesiCobaController::class, 'index']);

Route::get('/pengguna', [PenggunaController::class, 'index']);
Route::get('/pengguna/{id}', [PenggunaController::class, 'show']);
Route::post('/pengguna', [PenggunaController::class, 'store']);

Route::get('/kategori', [KategoriController::class, 'index']);
Route::post('/kategori', [KategoriController::class, 'store']);

Route::get('/pakaian', [PakaianController::class, 'index']);
Route::post('/pakaian', [PakaianController::class, 'store']);

Route::get('/sesi-coba', [SesiCobaController::class, 'index']);
Route::post('/sesi-coba', [SesiCobaController::class, 'store']);