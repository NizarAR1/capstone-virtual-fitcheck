<?php

namespace App\Http\Controllers;

use App\Models\Pakaian;
use App\Models\Pengguna;
use App\Models\SesiCoba;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SesiCobaController extends Controller
{
    public function index()
    {
        $sesiList = SesiCoba::with(['pengguna', 'pakaian.kategori'])
            ->orderByDesc('created_at')
            ->get();

        $penggunaList = Pengguna::orderBy('nama')->get();
        $pakaianList = Pakaian::with('kategori')->orderByDesc('created_at')->get();
        $hasilTerbaru = $sesiList->first();

        $vtonGradioUrl = $this->ambilGradioUrl();

        return view('sesi_coba.index', compact(
            'sesiList',
            'penggunaList',
            'pakaianList',
            'hasilTerbaru',
            'vtonGradioUrl'
        ));
    }

    public function store(Request $request)
    {
        set_time_limit(240);

        $request->validate([
            'pengguna_id' => 'required|exists:pengguna,id',
            'pakaian_id' => 'nullable|exists:pakaian,id',
            'gambar_baju_upload' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'nama_baju_baru' => 'nullable|string|max:150',
            'kategori_vton' => 'required|in:upper_body,lower_body,dresses',
            'mode_input' => 'required|in:kamera,upload',
            'foto_kamera_base64' => 'nullable|string',
            'foto_tubuh_upload' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:10240',
            'catatan_kecocokan' => 'nullable|string|max:500',
        ]);

        // 0. Pastikan URL server Gradio AI sudah dikonfigurasi sebelum menyimpan file
        $gradioUrl = $this->ambilGradioUrl();
        if (empty($gradioUrl)) {
            return back()
                ->withErrors([
                    'ai' => 'VTON_GRADIO_URL belum diisi di file .env. Jalankan notebook colab_vton_server.ipynb di Google Colab, salin link https://xxxx.gradio.live ke .env, lalu jalankan php artisan config:clear.',
                ])
                ->withInput();
        }

        // 1. Ambil atau simpan gambar baju (tanpa perlu hapus background manual)
        if ($request->hasFile('gambar_baju_upload')) {
            $pathBaju = $request->file('gambar_baju_upload')->store('baju', 'public');
            $namaBaju = $request->filled('nama_baju_baru')
                ? trim($request->nama_baju_baru)
                : pathinfo($request->file('gambar_baju_upload')->getClientOriginalName(), PATHINFO_FILENAME);

            $pakaian = Pakaian::create([
                'pengguna_id' => $request->pengguna_id,
                'nama_baju' => $namaBaju ?: 'Baju Studio',
                'sumber_marketplace' => 'Upload Studio',
                'gambar_baju' => $pathBaju,
                'harga' => 0,
            ]);
        } elseif ($request->filled('pakaian_id')) {
            $pakaian = Pakaian::findOrFail($request->pakaian_id);
        } else {
            return back()
                ->withErrors(['baju' => 'Unggah gambar baju atau pilih baju dari katalog terlebih dahulu.'])
                ->withInput();
        }

        if (empty($pakaian->gambar_baju) || !Storage::disk('public')->exists($pakaian->gambar_baju)) {
            return back()
                ->withErrors(['baju' => 'File gambar baju yang dipilih tidak ditemukan di storage. Silakan upload ulang gambar baju.'])
                ->withInput();
        }

        // 2. Ambil foto tubuh asli (Mode Kamera Live ATAU Mode Upload Foto Tubuh)
        if ($request->mode_input === 'kamera') {
            if (!$request->filled('foto_kamera_base64')) {
                return back()
                    ->withErrors(['tubuh' => 'Kamera belum aktif atau gagal menangkap foto tubuh.'])
                    ->withInput();
            }

            $pathTubuh = $this->simpanGambarBase64($request->foto_kamera_base64, 'kamera', 'vf_cam_');
            if ($pathTubuh === null) {
                return back()
                    ->withErrors(['tubuh' => 'Format foto hasil jepretan kamera tidak valid.'])
                    ->withInput();
            }
        } else {
            if (!$request->hasFile('foto_tubuh_upload')) {
                return back()
                    ->withErrors(['tubuh' => 'Pilih file foto tubuh yang ingin dicoba terlebih dahulu.'])
                    ->withInput();
            }

            $pathTubuh = $request->file('foto_tubuh_upload')->store('kamera', 'public');
        }

        // 3. Kirim foto tubuh asli + foto baju ke endpoint Gradio AI kustom (CatVTON di Google Colab)
        [$pathHasil, $errorPesan] = $this->renderViaGradioKustom(
            $gradioUrl,
            $pathTubuh,
            $pakaian->gambar_baju,
            $request->kategori_vton
        );

        if ($errorPesan !== null || $pathHasil === null) {
            Storage::disk('public')->delete($pathTubuh);

            return back()
                ->withErrors(['ai' => $errorPesan ?: 'Gagal menerima gambar hasil render AI dari server Gradio.'])
                ->withInput();
        }

        // 4. Simpan riwayat sesi try-on ke database
        SesiCoba::create([
            'pengguna_id' => $request->pengguna_id,
            'pakaian_id' => $pakaian->id,
            'foto_kamera' => $pathTubuh,
            'hasil_ai' => $pathHasil,
            'status' => 'selesai',
            'catatan_kecocokan' => $request->catatan_kecocokan,
        ]);

        return redirect('/sesi-coba')->with('sukses', 'Render AI selesai! Pakaian telah terpasang secara realistis pada foto tubuh.');
    }

    private function ambilGradioUrl(): string
    {
        $url = trim((string) (config('services.vton.gradio_url') ?: env('VTON_GRADIO_URL', '')));

        return rtrim($url, '/');
    }

    private function renderViaGradioKustom(
        string $baseUrl,
        string $pathTubuh,
        string $pathBaju,
        string $kategoriVton
    ): array {
        $apiName = trim((string) (config('services.vton.api_name') ?: env('VTON_GRADIO_API_NAME', 'tryon')), '/');
        $steps = max(15, min(60, (int) (config('services.vton.steps') ?: env('VTON_GRADIO_STEPS', 45))));
        $guidanceScale = max(1.0, min(7.5, (float) (config('services.vton.guidance_scale') ?: env('VTON_GRADIO_GUIDANCE_SCALE', 3.0))));

        $clothTypeMap = [
            'upper_body' => 'upper',
            'lower_body' => 'lower',
            'dresses' => 'overall',
        ];
        $clothType = $clothTypeMap[$kategoriVton] ?? 'upper';

        try {
            $personBinary = $this->buatJpegTeroptimasi($pathTubuh);
            $clothBinary = $this->buatJpegTeroptimasi($pathBaju);

            $prefix = $this->deteksiPrefixGradio($baseUrl);

            $personServerPath = $this->uploadKeGradio($baseUrl, $prefix, $personBinary, 'person.jpg');
            $clothServerPath = $this->uploadKeGradio($baseUrl, $prefix, $clothBinary, 'cloth.jpg');

            $personFile = [
                'path' => $personServerPath,
                'orig_name' => 'person.jpg',
                'size' => strlen($personBinary),
                'mime_type' => 'image/jpeg',
                'meta' => ['_type' => 'gradio.FileData'],
            ];

            $clothFile = [
                'path' => $clothServerPath,
                'orig_name' => 'cloth.jpg',
                'size' => strlen($clothBinary),
                'mime_type' => 'image/jpeg',
                'meta' => ['_type' => 'gradio.FileData'],
            ];

            // Urutan parameter 100% cocok dengan endpoint `api_name="tryon"` di colab_vton_server.ipynb:
            // [person_image, cloth_image, cloth_type, num_inference_steps, guidance_scale]
            $payload = [
                'data' => [
                    $personFile,
                    $clothFile,
                    $clothType,
                    $steps,
                    $guidanceScale,
                ],
            ];

            return $this->eksekusiGradioCall($baseUrl, $prefix, $apiName, $payload);
        } catch (\Throwable $e) {
            return [null, 'Koneksi ke server AI Gradio bermasalah: ' . $e->getMessage()];
        }
    }

    private function deteksiPrefixGradio(string $baseUrl): string
    {
        $urlV5 = "{$baseUrl}/gradio_api/info";
        $cekV5 = $this->buatHttpClient($urlV5, [], 20)->get($urlV5);
        if ($cekV5->successful()) {
            return '/gradio_api';
        }

        $urlV4 = "{$baseUrl}/info";
        $cekV4 = $this->buatHttpClient($urlV4, [], 20)->get($urlV4);
        if ($cekV4->successful()) {
            return '';
        }

        throw new \RuntimeException(
            "Server Gradio di {$baseUrl} tidak dapat dihubungi (HTTP {$cekV5->status()}). Pastikan Google Colab masih berjalan dan link VTON_GRADIO_URL di .env masih aktif."
        );
    }

    private function uploadKeGradio(string $baseUrl, string $prefix, string $binary, string $fileName): string
    {
        $url = "{$baseUrl}{$prefix}/upload";
        $res = $this->buatHttpClient($url, [], 60)
            ->attach('files', $binary, $fileName)
            ->post($url);

        if (!$res->successful()) {
            throw new \RuntimeException('Gagal mengunggah gambar ke server Gradio (HTTP ' . $res->status() . ').');
        }

        $paths = $res->json();
        if (!is_array($paths) || empty($paths[0])) {
            throw new \RuntimeException('Server Gradio tidak mengembalikan path file hasil upload.');
        }

        return (string) $paths[0];
    }

    private function eksekusiGradioCall(string $baseUrl, string $prefix, string $apiName, array $payload): array
    {
        $callUrl = "{$baseUrl}{$prefix}/call/{$apiName}";
        $callRes = $this->buatHttpClient($callUrl, [], 60)->post($callUrl, $payload);

        if (!$callRes->successful()) {
            return [null, "Gagal memulai render di endpoint /call/{$apiName} (HTTP {$callRes->status()}): " . substr($callRes->body(), 0, 200)];
        }

        $eventId = $callRes->json()['event_id'] ?? null;
        if (empty($eventId)) {
            return [null, 'Event ID dari server Gradio tidak ditemukan.'];
        }

        $sseUrl = "{$baseUrl}{$prefix}/call/{$apiName}/{$eventId}";
        $sseRes = $this->buatHttpClient($sseUrl, [], 180)->get($sseUrl);

        if (!$sseRes->successful()) {
            return [null, 'Gagal membaca hasil stream Gradio (HTTP ' . $sseRes->status() . ').'];
        }

        [$outputUrl, $errSse] = $this->parseHasilSse($sseRes->body(), $baseUrl, $prefix);
        if ($outputUrl === null) {
            return [null, $errSse ?: 'Tidak ada gambar output yang dikembalikan oleh server AI.'];
        }

        $imgRes = $this->buatHttpClient($outputUrl, [], 60)->get($outputUrl);
        if (!$imgRes->successful() || strlen($imgRes->body()) < 100) {
            return [null, 'Gagal mengunduh file gambar hasil render dari server Gradio (HTTP ' . $imgRes->status() . ').'];
        }

        $fileName = 'hasil_ai/ai_vton_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.png';
        Storage::disk('public')->put($fileName, $imgRes->body());

        return [$fileName, null];
    }

    private function parseHasilSse(string $sseBody, string $baseUrl, string $prefix): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $sseBody);
        $currentEvent = '';
        $lastError = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, 'event:')) {
                $currentEvent = trim(substr($line, 6));
            } elseif (str_starts_with($line, 'data:')) {
                $raw = trim(substr($line, 5));

                if ($currentEvent === 'error') {
                    $decodedErr = json_decode($raw, true);
                    if (is_array($decodedErr) && (!empty($decodedErr['message']) || !empty($decodedErr['error']))) {
                        $lastError = (string) ($decodedErr['message'] ?? $decodedErr['error']);
                    } else {
                        $cleaned = trim($raw, '"');
                        $lastError = ($cleaned === '' || strtolower($cleaned) === 'null')
                            ? 'Server CatVTON di Google Colab gagal memproses gambar (cek log output sel Colab).'
                            : $cleaned;
                    }
                }

                if ($currentEvent === 'complete') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && isset($decoded[0])) {
                        $item = $decoded[0];

                        if (is_string($item) && $item !== '') {
                            return [$this->normalisasiUrlFileGradio($item, $baseUrl, $prefix), null];
                        }

                        if (is_array($item)) {
                            // Prioritaskan path via baseUrl publik agar tidak terjebak URL internal 127.0.0.1 dari tunnel Gradio
                            if (!empty($item['path'])) {
                                return ["{$baseUrl}{$prefix}/file=" . ltrim((string) $item['path'], ' '), null];
                            }
                            if (!empty($item['url'])) {
                                return [$this->normalisasiUrlFileGradio((string) $item['url'], $baseUrl, $prefix), null];
                            }
                        }
                    }
                }
            }
        }

        return [null, $lastError ?? 'Respons stream Gradio selesai tanpa menghasilkan gambar.'];
    }

    private function normalisasiUrlFileGradio(string $urlOrPath, string $baseUrl, string $prefix): string
    {
        if (str_starts_with($urlOrPath, 'http://') || str_starts_with($urlOrPath, 'https://')) {
            $parsed = parse_url($urlOrPath);
            $host = strtolower($parsed['host'] ?? '');
            if (in_array($host, ['127.0.0.1', 'localhost', '0.0.0.0'], true)) {
                $pathAndQuery = ($parsed['path'] ?? '') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');

                return $baseUrl . $pathAndQuery;
            }

            return $urlOrPath;
        }

        if (str_starts_with($urlOrPath, '/gradio_api/') || str_starts_with($urlOrPath, '/file=')) {
            return $baseUrl . $urlOrPath;
        }

        return "{$baseUrl}{$prefix}/file=" . $urlOrPath;
    }

    private function buatHttpClient(string $url, array $headers = [], int $timeout = 90): PendingRequest
    {
        $parsed = parse_url($url);
        $host = $parsed['host'] ?? null;
        $scheme = strtolower($parsed['scheme'] ?? 'https');
        $port = $parsed['port'] ?? ($scheme === 'https' ? 443 : 80);

        $curlOpts = [
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ];

        if ($host && !filter_var($host, FILTER_VALIDATE_IP)) {
            $ip = gethostbyname($host);
            if ($ip && $ip !== $host && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $curlOpts[CURLOPT_RESOLVE] = ["{$host}:{$port}:{$ip}"];
            }
        }

        $client = Http::withoutVerifying()
            ->withOptions([
                'force_ip_resolve' => 'v4',
                'curl' => $curlOpts,
            ])
            ->connectTimeout(30)
            ->timeout($timeout);

        if (!empty($headers)) {
            $client = $client->withHeaders($headers);
        }

        return $client;
    }

    private function buatJpegTeroptimasi(string $relativePath): string
    {
        $binary = Storage::disk('public')->get($relativePath);

        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($binary);
            if ($img !== false) {
                // Perbaiki orientasi EXIF otomatis jika foto diambil dari kamera HP
                if (function_exists('exif_read_data')) {
                    $fullPath = Storage::disk('public')->path($relativePath);
                    $exif = @exif_read_data($fullPath);
                    $orientation = $exif['Orientation'] ?? 1;
                    if ($orientation === 3) {
                        $img = imagerotate($img, 180, 0);
                    } elseif ($orientation === 6) {
                        $img = imagerotate($img, -90, 0);
                    } elseif ($orientation === 8) {
                        $img = imagerotate($img, 90, 0);
                    }
                }

                $w = imagesx($img);
                $h = imagesy($img);
                $maxDim = 1024;

                if ($w > $maxDim || $h > $maxDim) {
                    $scale = min($maxDim / $w, $maxDim / $h);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                    $resized = imagecreatetruecolor($nw, $nh);

                    // Isi latar putih bila sumber PNG transparan agar tidak jadi hitam saat disimpan JPEG
                    $white = imagecolorallocate($resized, 255, 255, 255);
                    imagefill($resized, 0, 0, $white);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($img);
                    $img = $resized;
                } else {
                    // Pastikan background putih jika PNG transparan tidak berubah jadi hitam
                    $flat = imagecreatetruecolor($w, $h);
                    $white = imagecolorallocate($flat, 255, 255, 255);
                    imagefill($flat, 0, 0, $white);
                    imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
                    imagedestroy($img);
                    $img = $flat;
                }

                ob_start();
                imagejpeg($img, null, 92);
                $jpegBinary = ob_get_clean();
                imagedestroy($img);

                if ($jpegBinary !== false && strlen($jpegBinary) > 0) {
                    return $jpegBinary;
                }
            }
        }

        return $binary;
    }

    private function simpanGambarBase64(string $base64Data, string $folder, string $prefix = 'vf_'): ?string
    {
        if (!preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/s', trim($base64Data), $matches)) {
            return null;
        }

        $mimeExt = strtolower($matches[1]);
        $ext = $mimeExt === 'jpeg' ? 'jpg' : $mimeExt;

        $imageBinary = base64_decode($matches[2], true);
        if ($imageBinary === false || strlen($imageBinary) < 100) {
            return null;
        }

        $fileName = $folder . '/' . $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        Storage::disk('public')->put($fileName, $imageBinary);

        return $fileName;
    }
}
