<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pakaian;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PakaianController extends Controller
{
    private const MARKETPLACES = ['Shopee', 'Tokopedia', 'TikTok Shop', 'Lazada'];

    /**
     * FR-08: Menampilkan katalog baju marketplace dengan filter where() & statistik count/avg.
     */
    public function index(Request $request): View
    {
        $selectedMarketplace = $request->query('marketplace');
        if ($selectedMarketplace && !in_array($selectedMarketplace, self::MARKETPLACES, true)) {
            $selectedMarketplace = null;
        }

        $pakaianQuery = Pakaian::with(['pengguna', 'kategori'])
            ->when($selectedMarketplace, function ($query) use ($selectedMarketplace) {
                $query->where('sumber_marketplace', $selectedMarketplace);
            })
            ->latest();

        $pakaianList = $pakaianQuery->get();

        $statsQuery = Pakaian::query()
            ->when($selectedMarketplace, function ($query) use ($selectedMarketplace) {
                $query->where('sumber_marketplace', $selectedMarketplace);
            });

        $totalBaju = $statsQuery->count();
        $rataRataHarga = (int) round((float) ($statsQuery->avg('harga') ?? 0));

        $penggunaList = Pengguna::orderBy('nama', 'asc')->get();
        $kategoriList = Kategori::orderBy('nama_kategori', 'asc')->get();
        $marketplaceList = self::MARKETPLACES;

        return view('pakaian.index', compact(
            'pakaianList',
            'penggunaList',
            'kategoriList',
            'marketplaceList',
            'selectedMarketplace',
            'totalBaju',
            'rataRataHarga'
        ));
    }

    /**
     * FR-06 & FR-07: Unggah foto baju marketplace dan sinkronisasi relasi multi-kategori (N:M).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pengguna_id' => ['required', 'exists:pengguna,id'],
            'nama_baju' => ['required', 'string', 'max:150'],
            'sumber_marketplace' => ['required', 'in:' . implode(',', self::MARKETPLACES)],
            'link_produk' => ['nullable', 'url', 'max:500'],
            'harga' => ['required', 'integer', 'min:0'],
            'gambar_baju' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'kategori_ids' => ['required', 'array', 'min:1'],
            'kategori_ids.*' => ['exists:kategori,id'],
        ], [
            'pengguna_id.required' => 'Pilih pengunggah terlebih dahulu.',
            'nama_baju.required' => 'Nama pakaian wajib diisi.',
            'sumber_marketplace.required' => 'Sumber marketplace wajib dipilih.',
            'link_produk.url' => 'Link produk harus berupa URL yang valid (diawali http:// atau https://).',
            'harga.required' => 'Harga pakaian wajib diisi.',
            'gambar_baju.required' => 'Foto pakaian wajib diunggah.',
            'gambar_baju.mimes' => 'Format gambar harus PNG, JPG, JPEG, atau WEBP.',
            'gambar_baju.max' => 'Ukuran gambar maksimal 4 MB.',
            'kategori_ids.required' => 'Pilih minimal satu kategori gaya.',
        ]);

        $gambarPath = $request->file('gambar_baju')->store('baju', 'public');

        $pakaian = Pakaian::create([
            'pengguna_id' => $validated['pengguna_id'],
            'nama_baju' => $validated['nama_baju'],
            'sumber_marketplace' => $validated['sumber_marketplace'],
            'link_produk' => $validated['link_produk'] ?? null,
            'gambar_baju' => $gambarPath,
            'harga' => $validated['harga'],
        ]);

        $pakaian->kategori()->sync($validated['kategori_ids']);

        return redirect()
            ->route('pakaian.index')
            ->with('success', "Pakaian \"{$validated['nama_baju']}\" berhasil diunggah ke katalog.");
    }
}
