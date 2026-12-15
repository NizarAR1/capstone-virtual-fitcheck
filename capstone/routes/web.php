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
Route::get('/tes-ai', function () {
    $token = config('services.replicate.token');
    if (empty($token)) {
        return response()->json([
            'hasil' => 'TOKEN KOSONG',
            'solusi' => 'Cek REPLICATE_API_TOKEN di .env dan config/services.php, lalu jalankan php artisan config:clear',
        ]);
    }

    $sslError = null;
    try {
        \Illuminate\Support\Facades\Http::withToken($token)->timeout(15)->get('https://api.replicate.com/v1/account');
    } catch (\Throwable $e) {
        $sslError = $e->getMessage();
    }

    try {
        $r = \Illuminate\Support\Facades\Http::withoutVerifying()
            ->withToken($token)
            ->timeout(30)
            ->post('https://api.replicate.com/v1/predictions', [
                'version' => 'c871bb9b046607b680449ecbae55fd8c6d945e0a1948644bf2361b3d021d3ff4',
                'input' => [
                    'human_img' => 'https://raw.githubusercontent.com/yisol/IDM-VTON/main/example/human/00034_00.jpg',
                    'garm_img' => 'https://raw.githubusercontent.com/yisol/IDM-VTON/main/example/cloth/00008_00.jpg',
                    'garment_des' => 'shirt',
                ],
            ]);

        return response()->json([
            'token_terbaca' => true,
            'error_ssl_xampp' => $sslError ?? 'Aman',
            'http_status' => $r->status(),
            'respons_replicate' => $r->json(),
        ]);
    } catch (\Throwable $e) {
        return response()->json(['error_koneksi' => $e->getMessage()]);
    }
});