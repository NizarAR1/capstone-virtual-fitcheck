<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:user,admin',
        ]);

        $data['password'] = Hash::make($data['password'] ?: 'password123');

        Pengguna::create($data);

        return redirect('/pengguna')->with('sukses', 'Data pengguna berhasil ditambahkan.');
    }
}
