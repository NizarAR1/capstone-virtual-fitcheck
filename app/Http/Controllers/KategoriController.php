<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriController extends Controller
{
    /**
     * FR-04: Menampilkan daftar master kategori pakaian beserta jumlah pakaian terkait.
     */
    public function index(): View
    {
        $kategoriList = Kategori::withCount('pakaian')
            ->orderBy('nama_kategori', 'asc')
            ->get();

        return view('kategori.index', compact('kategoriList'));
    }

    /**
     * FR-05: Menyimpan data master kategori pakaian baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', 'unique:kategori,nama_kategori'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Kategori tersebut sudah ada di daftar.',
        ]);

        Kategori::create([
            'nama_kategori' => $validated['nama_kategori'],
        ]);

        return redirect()
            ->route('kategori.index')
            ->with('success', "Kategori \"{$validated['nama_kategori']}\" berhasil ditambahkan.");
    }
}
