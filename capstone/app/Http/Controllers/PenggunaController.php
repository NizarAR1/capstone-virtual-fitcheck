<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;

class PenggunaController extends Controller
{
    public function index()
    {
        $penggunaList = Pengguna::withCount(['pakaian', 'sesiCoba'])
            ->orderBy('nama', 'asc')
            ->get();

        return view('pengguna.index', compact('penggunaList'));
    }

    public function show(string $id)
    {
        $pengguna = Pengguna::with('sesiCoba.pakaian.kategori')->findOrFail($id);

        return view('pengguna.show', compact('pengguna'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|unique:pengguna,email',
            'role' => 'required|in:user,admin',
        ]);

        Pengguna::create($data);

        return redirect('/pengguna')->with('sukses', 'Data pengguna berhasil ditambahkan.');
    }
}