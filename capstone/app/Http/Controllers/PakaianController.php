<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pakaian;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PakaianController extends Controller
{
    public function index(Request $request)
    {
        $query = Pakaian::with(['pengguna', 'kategori']);

        if ($request->filled('marketplace')) {
            $query->where('sumber_marketplace', $request->marketplace);
        }
        if ($request->filled('jenis_item')) {
            $query->where('jenis_item', $request->jenis_item);
        }

        $pakaianList = $query->orderByDesc('created_at')->get();
        $totalBaju = Pakaian::count();
        $rataHarga = Pakaian::avg('harga') ?? 0;

        $penggunaList = Pengguna::orderBy('nama')->get();
        $kategoriList = Kategori::orderBy('nama_kategori')->get();
        $jenisLabels = Pakaian::JENIS_LABELS;

        return view('pakaian.index', compact(
            'pakaianList',
            'totalBaju',
            'rataHarga',
            'penggunaList',
            'kategoriList',
            'jenisLabels'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_baju' => 'required|string|max:150',
            'jenis_item' => 'required|in:upper_body,lower_body,dresses,shoes,hat,glasses,accessory',
            'sumber_marketplace' => 'required|string|max:50',
            'link_produk' => 'nullable|url',
            'harga' => 'required|integer|min:0',
            'gambar_baju' => 'required|image|mimes:png,jpg,jpeg,webp|max:5120',
            'kategori_ids' => 'nullable|array',
            'kategori_ids.*' => 'exists:kategori,id',
        ]);

        $pathGambar = $request->file('gambar_baju')->store('baju', 'public');

        $pakaian = Pakaian::create([
            'pengguna_id' => Auth::id(),
            'nama_baju' => trim($request->nama_baju),
            'jenis_item' => $request->jenis_item,
            'sumber_marketplace' => $request->sumber_marketplace,
            'link_produk' => $request->link_produk,
            'harga' => $request->harga,
            'gambar_baju' => $pathGambar,
        ]);

        if ($request->filled('kategori_ids')) {
            $pakaian->kategori()->sync($request->kategori_ids);
        }

        return redirect('/pakaian')->with('sukses', 'Item fashion berhasil diunggah ke katalog dan siap digabungkan di Studio!');
    }
}
