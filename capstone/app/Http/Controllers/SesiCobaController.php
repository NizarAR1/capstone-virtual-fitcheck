<?php

namespace App\Http\Controllers;

use App\Models\Pakaian;
use App\Models\Pengguna;
use App\Models\SesiCoba;
use Illuminate\Http\Request;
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

        return view('sesi_coba.index', compact('sesiList', 'penggunaList', 'pakaianList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pengguna_id' => 'required|exists:pengguna,id',
            'pakaian_id' => 'required|exists:pakaian,id',
            'foto_kamera_base64' => 'required|string',
            'hasil_ai_base64' => 'required|string',
            'catatan_kecocokan' => 'nullable|string|max:500',
        ]);

        $pathKamera = $this->simpanGambarBase64($request->foto_kamera_base64, 'kamera');
        $pathHasil = $this->simpanGambarBase64($request->hasil_ai_base64, 'hasil_ai');

        SesiCoba::create([
            'pengguna_id' => $request->pengguna_id,
            'pakaian_id' => $request->pakaian_id,
            'foto_kamera' => $pathKamera,
            'hasil_ai' => $pathHasil,
            'status' => 'selesai',
            'catatan_kecocokan' => $request->catatan_kecocokan,
        ]);

        return redirect('/sesi-coba')->with('sukses', 'Hasil coba baju berhasil disimpan ke riwayat!');
    }

    private function simpanGambarBase64(string $base64Data, string $folder): string
    {
        $parts = explode(',', $base64Data);
        $imageBinary = base64_decode(end($parts));
        $fileName = $folder . '/' . uniqid('vf_') . '.png';

        Storage::disk('public')->put($fileName, $imageBinary);

        return $fileName;
    }
}