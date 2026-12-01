<?php

namespace App\Http\Controllers;

use App\Models\Pakaian;
use App\Models\Pengguna;
use App\Models\SesiCoba;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SesiCobaController extends Controller
{
    /**
     * FR-09, FR-10, FR-12: Menampilkan Studio Kamera Try-On dan Riwayat Sesi Coba.
     */
    public function index(Request $request): View
    {
        $penggunaList = Pengguna::orderBy('nama', 'asc')->get();
        $pakaianList = Pakaian::with(['pengguna', 'kategori'])
            ->latest()
            ->get();

        $riwayatList = SesiCoba::with(['pengguna', 'pakaian.kategori'])
            ->latest()
            ->get();

        $selectedPakaianId = $request->query('pakaian_id');

        return view('sesi_coba.index', compact(
            'penggunaList',
            'pakaianList',
            'riwayatList',
            'selectedPakaianId'
        ));
    }

    /**
     * FR-11: Memproses foto kamera & baju melalui Replicate IDM-VTON (atau fallback Canvas 2D) lalu simpan.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pengguna_id' => ['required', 'exists:pengguna,id'],
            'pakaian_id' => ['required', 'exists:pakaian,id'],
            'foto_kamera_base64' => ['required', 'string'],
            'hasil_canvas_base64' => ['nullable', 'string'],
            'catatan_kecocokan' => ['nullable', 'string', 'max:1000'],
            'render_mode' => ['nullable', 'in:auto,fallback'],
        ], [
            'pengguna_id.required' => 'Pilih pengguna yang melakukan sesi coba.',
            'pakaian_id.required' => 'Pilih pakaian yang akan dicoba.',
            'foto_kamera_base64.required' => 'Foto kamera belum diambil. Silakan nyalakan kamera dan ambil foto terlebih dahulu.',
        ]);

        $kameraPath = $this->saveBase64Image($validated['foto_kamera_base64'], 'kamera');
        if (!$kameraPath) {
            return back()
                ->withInput()
                ->with('error', 'Format data foto kamera tidak valid. Silakan ambil foto ulang.');
        }

        $pakaian = Pakaian::with('kategori')->findOrFail($validated['pakaian_id']);
        $replicateToken = trim((string) config('services.replicate.token'));
        $renderMode = $validated['render_mode'] ?? 'auto';

        $hasilPath = null;
        $status = 'selesai_fallback';
        $flashMessage = 'Sesi try-on berhasil disimpan menggunakan mode pratinjau Canvas 2D lokal.';

        if ($replicateToken !== '' && $renderMode === 'auto') {
            $aiResultPath = $this->renderWithReplicate(
                $replicateToken,
                $kameraPath,
                $pakaian
            );

            if ($aiResultPath) {
                $hasilPath = $aiResultPath;
                $status = 'selesai_ai';
                $flashMessage = 'Sesi try-on berhasil dirender oleh AI Replicate IDM-VTON dan disimpan!';
            } else {
                $flashMessage = 'API Replicate sedang tidak merespons atau format gambar tidak didukung; sesi otomatis disimpan dengan fallback Canvas 2D lokal.';
            }
        }

        if (!$hasilPath) {
            $fallbackSource = $validated['hasil_canvas_base64'] ?? $validated['foto_kamera_base64'];
            $hasilPath = $this->saveBase64Image($fallbackSource, 'hasil') ?? $kameraPath;
        }

        SesiCoba::create([
            'pengguna_id' => $validated['pengguna_id'],
            'pakaian_id' => $pakaian->id,
            'foto_kamera' => $kameraPath,
            'hasil_ai' => $hasilPath,
            'status' => $status,
            'catatan_kecocokan' => $validated['catatan_kecocokan'] ?? null,
        ]);

        return redirect()
            ->route('sesi-coba.index')
            ->with('success', $flashMessage);
    }

    /**
     * Fase 2: Memperbarui catatan kecocokan pada riwayat sesi try-on.
     */
    public function update(Request $request, SesiCoba $sesiCoba): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_kecocokan' => ['nullable', 'string', 'max:1000'],
        ], [
            'catatan_kecocokan.max' => 'Catatan kecocokan maksimal 1000 karakter.',
        ]);

        $sesiCoba->update([
            'catatan_kecocokan' => $validated['catatan_kecocokan'] ?? null,
        ]);

        return redirect()
            ->route('sesi-coba.index')
            ->with('success', 'Catatan kecocokan sesi try-on berhasil diperbarui.');
    }

    /**
     * Fase 2: Mengunduh foto hasil try-on (atau foto kamera jika hasil belum tersedia).
     */
    public function download(SesiCoba $sesiCoba): StreamedResponse|RedirectResponse
    {
        $targetPath = $sesiCoba->hasil_ai ?: $sesiCoba->foto_kamera;

        if (!$targetPath || !Storage::disk('public')->exists($targetPath)) {
            return redirect()
                ->route('sesi-coba.index')
                ->with('error', 'File gambar hasil try-on tidak ditemukan di penyimpanan.');
        }

        $extension = pathinfo($targetPath, PATHINFO_EXTENSION) ?: 'png';
        $filename = 'virtual-fitcheck-sesi-' . $sesiCoba->id . '.' . $extension;

        return Storage::disk('public')->download($targetPath, $filename);
    }

    /**
     * Fase 2: Menghapus riwayat sesi try-on beserta pembersihan file gambar di storage publik.
     */
    public function destroy(SesiCoba $sesiCoba): RedirectResponse
    {
        $paths = array_unique(array_filter([
            $sesiCoba->foto_kamera,
            $sesiCoba->hasil_ai,
        ]));

        foreach ($paths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $sesiCoba->delete();

        return redirect()
            ->route('sesi-coba.index')
            ->with('success', 'Riwayat sesi try-on dan file gambar terkait berhasil dihapus.');
    }

    /**
     * Memanggil Replicate IDM-VTON API dan melakukan polling hingga selesai.
     */
    private function renderWithReplicate(string $token, string $kameraPath, Pakaian $pakaian): ?string
    {
        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(120);
            }

            $humanBytes = Storage::disk('public')->get($kameraPath);
            $garmentPath = $pakaian->gambar_baju;

            if (!$humanBytes || !Storage::disk('public')->exists($garmentPath)) {
                return null;
            }

            $garmentMime = Storage::disk('public')->mimeType($garmentPath) ?: 'image/png';
            // IDM-VTON membutuhkan gambar raster (png/jpg/webp)
            if ($garmentMime === 'image/svg+xml') {
                return null;
            }

            $humanMime = Storage::disk('public')->mimeType($kameraPath) ?: 'image/png';
            $garmentBytes = Storage::disk('public')->get($garmentPath);
            $humanDataUri = "data:{$humanMime};base64," . base64_encode($humanBytes);
            $garmentDataUri = "data:{$garmentMime};base64," . base64_encode($garmentBytes);

            $kategoriText = $pakaian->kategori->pluck('nama_kategori')->implode(', ');
            $garmentDescription = trim($pakaian->nama_baju . ($kategoriText !== '' ? " ({$kategoriText})" : ''));
            $garmentCategory = $this->resolveIdmVtonCategory($garmentDescription);

            $response = Http::withToken($token)
                ->timeout(20)
                ->post('https://api.replicate.com/v1/predictions', [
                    'version' => 'c871bb9b046607b680449ecbae55fd8c6d945e0a1948644bf2361b3d021d3ff4',
                    'input' => [
                        'human_img' => $humanDataUri,
                        'garm_img' => $garmentDataUri,
                        'garment_des' => $garmentDescription,
                        'category' => $garmentCategory,
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('Replicate prediction creation failed', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 300),
                ]);
                return null;
            }

            $prediction = $response->json();
            $pollUrl = $prediction['urls']['get'] ?? null;
            if (!$pollUrl) {
                return null;
            }

            $maxAttempts = 25;
            for ($i = 0; $i < $maxAttempts; $i++) {
                $status = $prediction['status'] ?? '';
                if ($status === 'succeeded') {
                    $output = $prediction['output'] ?? null;
                    $outputUrl = is_array($output) ? ($output[0] ?? null) : $output;
                    if (is_string($outputUrl) && $outputUrl !== '') {
                        return $this->downloadRemoteImage($outputUrl, 'hasil');
                    }
                    return null;
                }

                if (in_array($status, ['failed', 'canceled'], true)) {
                    Log::warning('Replicate prediction ended without success', [
                        'status' => $status,
                        'error' => $prediction['error'] ?? null,
                    ]);
                    return null;
                }

                sleep(2);
                $pollResponse = Http::withToken($token)->timeout(15)->get($pollUrl);
                if (!$pollResponse->successful()) {
                    return null;
                }
                $prediction = $pollResponse->json();
            }
        } catch (\Throwable $e) {
            Log::warning('Replicate IDM-VTON fallback triggered: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Menentukan kategori garmin IDM-VTON berdasarkan deskripsi baju & kategorinya.
     */
    private function resolveIdmVtonCategory(string $description): string
    {
        $lower = Str::lower($description);

        if (Str::contains($lower, ['celana', 'rok', 'jeans', 'chino', 'pants', 'skirt', 'trousers'])) {
            return 'lower_body';
        }

        if (Str::contains($lower, ['dress', 'gamis', 'gaun', 'terusan', 'jumpsuit'])) {
            return 'dresses';
        }

        return 'upper_body';
    }

    private function saveBase64Image(string $dataUrl, string $folder): ?string
    {
        if (!preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/i', trim($dataUrl), $matches)) {
            return null;
        }

        $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) === 0) {
            return null;
        }

        $filename = $folder . '/' . Str::uuid() . '.' . $extension;
        Storage::disk('public')->put($filename, $binary);

        return $filename;
    }

    private function downloadRemoteImage(string $url, string $folder): ?string
    {
        $imageResponse = Http::timeout(20)->get($url);
        if (!$imageResponse->successful()) {
            return null;
        }

        $filename = $folder . '/' . Str::uuid() . '.png';
        Storage::disk('public')->put($filename, $imageResponse->body());

        return $filename;
    }
}
