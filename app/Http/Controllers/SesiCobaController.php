<?php

namespace App\Http\Controllers;

use App\Models\Pakaian;
use App\Models\Pengguna;
use App\Models\SesiCoba;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SesiCobaController extends Controller
{
    private const ALL_SLOTS = [
        'upper_body',
        'lower_body',
        'dresses',
        'shoes',
        'hat',
        'glasses',
        'accessory',
    ];

    public function index()
    {
        /** @var Pengguna $penggunaAktif */
        $penggunaAktif = Auth::user();

        $sesiQuery = SesiCoba::with(['pengguna', 'pakaian.kategori'])
            ->orderByDesc('created_at');

        if ($penggunaAktif->role !== 'admin') {
            $sesiQuery->where('pengguna_id', $penggunaAktif->id);
        }

        $sesiList = $sesiQuery->get();
        $pakaianList = Pakaian::with('kategori')->orderByDesc('created_at')->get();
        $hasilTerbaru = $sesiList->first();
        $vtonGradioUrl = $this->ambilGradioUrl();
        $jenisLabels = Pakaian::JENIS_LABELS;

        return view('sesi_coba.index', compact(
            'penggunaAktif',
            'sesiList',
            'pakaianList',
            'hasilTerbaru',
            'vtonGradioUrl',
            'jenisLabels'
        ));
    }

    public function store(Request $request)
    {
        set_time_limit(420);

        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();

        $rules = [
            'mode_tubuh' => 'required|in:profil,kamera,upload',
            'mode_pakaian' => 'required|in:pisah,terusan',
            'foto_kamera_base64' => 'nullable|string',
            'foto_tubuh_upload' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:10240',
            'simpan_ke_profil' => 'nullable|boolean',
            'deskripsi_aksesoris' => 'nullable|string|max:120',
            'catatan_kecocokan' => 'nullable|string|max:500',
        ];

        foreach (self::ALL_SLOTS as $slot) {
            $rules["items.{$slot}.upload"] = 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120';
            $rules["items.{$slot}.pakaian_id"] = 'nullable|exists:pakaian,id';
            $rules["items.{$slot}.nama"] = 'nullable|string|max:150';
        }

        $request->validate($rules);

        // 0. Pastikan server AI Gradio sudah dikonfigurasi
        $gradioUrl = $this->ambilGradioUrl();
        if (empty($gradioUrl)) {
            return back()
                ->withErrors([
                    'ai' => 'VTON_GRADIO_URL belum diisi di file .env. Jalankan notebook colab_vton_server.ipynb di Google Colab, salin link https://xxxx.gradio.live ke .env, lalu jalankan php artisan config:clear.',
                ])
                ->withInput($request->except('foto_kamera_base64'));
        }

        // 1. Kumpulkan semua item outfit yang di-upload atau dipilih dari katalog
        $activeSlots = $request->mode_pakaian === 'terusan'
            ? ['dresses', 'shoes', 'hat', 'glasses', 'accessory']
            : ['upper_body', 'lower_body', 'shoes', 'hat', 'glasses', 'accessory'];

        $selectedItems = [];
        $daftarItemMeta = [];

        foreach ($activeSlots as $slot) {
            $pakaian = null;

            if ($request->hasFile("items.{$slot}.upload")) {
                $file = $request->file("items.{$slot}.upload");
                $pathItem = $file->store('baju', 'public');
                $namaInput = trim((string) $request->input("items.{$slot}.nama", ''));
                $namaDefault = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

                $pakaian = Pakaian::create([
                    'pengguna_id' => $pengguna->id,
                    'nama_baju' => $namaInput !== '' ? $namaInput : ($namaDefault ?: (Pakaian::JENIS_LABELS[$slot] ?? 'Item')),
                    'jenis_item' => $slot,
                    'sumber_marketplace' => 'Upload Studio',
                    'gambar_baju' => $pathItem,
                    'harga' => 0,
                ]);
            } elseif ($request->filled("items.{$slot}.pakaian_id")) {
                $pakaian = Pakaian::findOrFail($request->input("items.{$slot}.pakaian_id"));
                if (empty($pakaian->gambar_baju) || !Storage::disk('public')->exists($pakaian->gambar_baju)) {
                    return back()
                        ->withErrors(['items' => 'Gambar katalog untuk slot ' . (Pakaian::JENIS_LABELS[$slot] ?? $slot) . ' tidak ditemukan di storage.'])
                        ->withInput($request->except('foto_kamera_base64'));
                }
            }

            if ($pakaian !== null) {
                $selectedItems[$slot] = $pakaian;
                $daftarItemMeta[] = [
                    'slot' => $slot,
                    'label' => Pakaian::JENIS_LABELS[$slot] ?? $slot,
                    'pakaian_id' => $pakaian->id,
                    'nama' => $pakaian->nama_baju,
                    'gambar' => $pakaian->gambar_baju,
                ];
            }
        }

        if (empty($selectedItems)) {
            return back()
                ->withErrors(['items' => 'Pilih atau unggah minimal 1 item (baju, celana, terusan, sepatu, topi, kacamata, atau aksesoris) terlebih dahulu.'])
                ->withInput($request->except('foto_kamera_base64'));
        }

        // 2. Resolusi foto tubuh (Default: Foto Profil Pengguna, atau Kamera Live, atau Upload Sementara)
        $pathTubuh = null;
        $isTempTubuh = false;

        if ($request->mode_tubuh === 'profil') {
            if (empty($pengguna->foto_tubuh) || !Storage::disk('public')->exists($pengguna->foto_tubuh)) {
                return back()
                    ->withErrors(['tubuh' => 'Anda belum memiliki foto badan utama di profil. Unggah di menu Profil atau gunakan mode Kamera/Upload.'])
                    ->withInput($request->except('foto_kamera_base64'));
            }
            $pathTubuh = $pengguna->foto_tubuh;
        } elseif ($request->mode_tubuh === 'kamera') {
            if (!$request->filled('foto_kamera_base64')) {
                return back()
                    ->withErrors(['tubuh' => 'Kamera belum aktif atau gagal menangkap foto badan.'])
                    ->withInput($request->except('foto_kamera_base64'));
            }
            $pathTubuh = $this->simpanGambarBase64($request->foto_kamera_base64, 'kamera', 'vf_cam_');
            if ($pathTubuh === null) {
                return back()
                    ->withErrors(['tubuh' => 'Format foto hasil jepretan kamera tidak valid.'])
                    ->withInput($request->except('foto_kamera_base64'));
            }
            $isTempTubuh = true;
        } else {
            if (!$request->hasFile('foto_tubuh_upload')) {
                return back()
                    ->withErrors(['tubuh' => 'Pilih file foto badan terlebih dahulu.'])
                    ->withInput($request->except('foto_kamera_base64'));
            }
            $pathTubuh = $request->file('foto_tubuh_upload')->store('kamera', 'public');
            $isTempTubuh = true;
        }

        // Opsional: jadikan foto kamera/upload sebagai foto profil utama pengguna
        if ($isTempTubuh && $request->boolean('simpan_ke_profil')) {
            $ext = pathinfo($pathTubuh, PATHINFO_EXTENSION) ?: 'jpg';
            $profilPath = 'profil_tubuh/body_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            Storage::disk('public')->copy($pathTubuh, $profilPath);

            if ($pengguna->foto_tubuh && str_contains($pengguna->foto_tubuh, '/') && $pengguna->foto_tubuh !== $pathTubuh) {
                Storage::disk('public')->delete($pengguna->foto_tubuh);
            }
            $pengguna->update(['foto_tubuh' => $profilPath]);
        }

        // 3. Kirim foto tubuh + seluruh item terpilih ke Colab Gradio AI (CatVTON + SD1.5 IP-Adapter)
        $accessoryDesc = trim((string) $request->input('deskripsi_aksesoris', ''));
        if ($accessoryDesc === '' && isset($selectedItems['accessory'])) {
            $accessoryDesc = $selectedItems['accessory']->nama_baju;
        }

        [$pathHasil, $errorPesan] = $this->renderOutfitViaGradio(
            $gradioUrl,
            $pathTubuh,
            $selectedItems,
            $accessoryDesc ?: 'fashion bag accessory'
        );

        if ($errorPesan !== null || $pathHasil === null) {
            if ($isTempTubuh) {
                Storage::disk('public')->delete($pathTubuh);
            }

            return back()
                ->withErrors(['ai' => $errorPesan ?: 'Gagal menerima gambar hasil render AI dari server Gradio.'])
                ->withInput($request->except('foto_kamera_base64'));
        }

        // 4. Simpan riwayat sesi try-on (menyimpan seluruh daftar item gabungan di kolom JSON `daftar_item`)
        SesiCoba::create([
            'pengguna_id' => $pengguna->id,
            'pakaian_id' => $daftarItemMeta[0]['pakaian_id'],
            'daftar_item' => $daftarItemMeta,
            'foto_kamera' => $pathTubuh,
            'hasil_ai' => $pathHasil,
            'status' => 'selesai',
            'catatan_kecocokan' => $request->catatan_kecocokan,
        ]);

        $jumlahItem = count($daftarItemMeta);

        return redirect('/sesi-coba')->with(
            'sukses',
            "Render AI selesai! {$jumlahItem} item outfit berhasil digabungkan secara realistis pada foto tubuh Anda."
        );
    }

    private function ambilGradioUrl(): string
    {
        $url = trim((string) (config('services.vton.gradio_url') ?: env('VTON_GRADIO_URL', '')));

        return rtrim($url, '/');
    }

    private function renderOutfitViaGradio(
        string $baseUrl,
        string $pathTubuh,
        array $selectedItems,
        string $accessoryDesc
    ): array {
        $steps = max(15, min(60, (int) (config('services.vton.steps') ?: env('VTON_GRADIO_STEPS', 45))));
        $guidanceScale = max(1.0, min(7.5, (float) (config('services.vton.guidance_scale') ?: env('VTON_GRADIO_GUIDANCE_SCALE', 3.0))));

        try {
            $prefix = $this->deteksiPrefixGradio($baseUrl);

            $personBinary = $this->buatJpegTeroptimasi($pathTubuh);
            $personServerPath = $this->uploadKeGradio($baseUrl, $prefix, $personBinary, 'person.jpg');
            $personFile = $this->buatGradioFileData($personServerPath, 'person.jpg', strlen($personBinary));

            $slotFiles = [];
            foreach (self::ALL_SLOTS as $slot) {
                if (isset($selectedItems[$slot])) {
                    $bin = $this->buatJpegTeroptimasi($selectedItems[$slot]->gambar_baju);
                    $serverPath = $this->uploadKeGradio($baseUrl, $prefix, $bin, "{$slot}.jpg");
                    $slotFiles[$slot] = $this->buatGradioFileData($serverPath, "{$slot}.jpg", strlen($bin));
                } else {
                    $slotFiles[$slot] = null;
                }
            }

            // Urutan parameter 100% cocok dengan endpoint `api_name="tryon_outfit"` di colab_vton_server.ipynb:
            // [person, upper, lower, dress, shoes, hat, glasses, accessory, accessory_desc, steps, guidance_scale]
            $payload = [
                'data' => [
                    $personFile,
                    $slotFiles['upper_body'],
                    $slotFiles['lower_body'],
                    $slotFiles['dresses'],
                    $slotFiles['shoes'],
                    $slotFiles['hat'],
                    $slotFiles['glasses'],
                    $slotFiles['accessory'],
                    $accessoryDesc,
                    $steps,
                    $guidanceScale,
                ],
            ];

            return $this->eksekusiGradioCall($baseUrl, $prefix, 'tryon_outfit', $payload);
        } catch (\Throwable $e) {
            return [null, 'Koneksi ke server AI Gradio bermasalah: ' . $e->getMessage()];
        }
    }

    private function buatGradioFileData(string $serverPath, string $origName, int $size): array
    {
        return [
            'path' => $serverPath,
            'orig_name' => $origName,
            'size' => $size,
            'mime_type' => 'image/jpeg',
            'meta' => ['_type' => 'gradio.FileData'],
        ];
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
            throw new \RuntimeException("Gagal mengunggah {$fileName} ke server Gradio (HTTP {$res->status()}).");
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

        if ($callRes->status() === 404) {
            return [null, "Endpoint /call/{$apiName} belum ditemukan di server Colab Anda. Jalankan ulang notebook colab_vton_server.ipynb versi terbaru (Multi-Item Outfit) di Google Colab, lalu perbarui VTON_GRADIO_URL di .env."];
        }

        if (!$callRes->successful()) {
            return [null, "Gagal memulai render di endpoint /call/{$apiName} (HTTP {$callRes->status()}): " . substr($callRes->body(), 0, 200)];
        }

        $eventId = $callRes->json()['event_id'] ?? null;
        if (empty($eventId)) {
            return [null, 'Event ID dari server Gradio tidak ditemukan.'];
        }

        $sseUrl = "{$baseUrl}{$prefix}/call/{$apiName}/{$eventId}";
        $sseRes = $this->buatHttpClient($sseUrl, [], 360)->get($sseUrl);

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
                            ? 'Server AI di Google Colab gagal memproses gambar (cek log output sel Colab).'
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

                    $white = imagecolorallocate($resized, 255, 255, 255);
                    imagefill($resized, 0, 0, $white);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($img);
                    $img = $resized;
                } else {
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
