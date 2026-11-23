<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function index()
    {
        $kategoriList = Kategori::withCount('pakaian')
            ->orderBy('nama_kategori', 'asc')
            ->get();

        return view('kategori.index', compact('kategoriList'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kategori' => 'required|string|max:50',
        ]);

        Kategori::create($data);

        return redirect('/kategori')->with('sukses', 'Kategori pakaian berhasil ditambahkan.');
    }
}