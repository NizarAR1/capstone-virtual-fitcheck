<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    /**
     * FR-01: Menampilkan seluruh pengguna terurut abjad beserta jumlah pakaian & sesi coba.
     */
    public function index(): View
    {
        $penggunaList = Pengguna::withCount(['pakaian', 'sesiCoba'])
            ->orderBy('nama', 'asc')
            ->get();

        return view('pengguna.index', compact('penggunaList'));
    }

    /**
     * FR-02: Menyimpan data pengguna baru beserta validasi server-side.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:pengguna,email'],
            'role' => ['required', 'in:user,admin'],
            'foto_tubuh' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], [
            'nama.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar pada pengguna lain.',
            'role.in' => 'Peran pengguna harus user atau admin.',
            'foto_tubuh.image' => 'Foto tubuh harus berupa gambar.',
            'foto_tubuh.max' => 'Ukuran foto tubuh maksimal 4 MB.',
        ]);

        $fotoTubuhPath = null;
        if ($request->hasFile('foto_tubuh')) {
            $fotoTubuhPath = $request->file('foto_tubuh')->store('tubuh', 'public');
        }

        Pengguna::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'foto_tubuh' => $fotoTubuhPath,
        ]);

        return redirect()
            ->route('pengguna.index')
            ->with('success', "Pengguna \"{$validated['nama']}\" berhasil ditambahkan.");
    }

    /**
     * FR-03: Menampilkan detail profil pengguna dan riwayat relasi bersarang tanpa N+1 query.
     */
    public function show(int $id): View
    {
        $pengguna = Pengguna::with(['pakaian.kategori', 'sesiCoba.pakaian.kategori'])
            ->withCount(['pakaian', 'sesiCoba'])
            ->findOrFail($id);

        return view('pengguna.show', compact('pengguna'));
    }
}
