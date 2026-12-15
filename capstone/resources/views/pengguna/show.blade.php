@extends('layouts.app')

@section('title', 'Detail Pengguna — ' . $pengguna->nama)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0">Detail Pengguna: {{ $pengguna->nama }}</h3>
        <p class="text-muted mb-0">{{ $pengguna->email }} &bull; Role: {{ $pengguna->role }}</p>
    </div>
    <a href="/pengguna" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-bold">Riwayat Sesi Virtual Try-On</div>
    <div class="card-body">
        @if (count($pengguna->sesiCoba) === 0)
            <p class="text-muted mb-0">Pengguna ini belum memiliki riwayat coba outfit.</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Item Outfit Dicoba</th>
                            <th>Foto Awal</th>
                            <th>Hasil Try-On</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengguna->sesiCoba as $sesi)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    @if (!empty($sesi->daftar_item) && is_array($sesi->daftar_item))
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($sesi->daftar_item as $it)
                                                <span class="badge bg-info-subtle text-info-emphasis border">
                                                    {{ $it['label'] ?? $it['slot'] ?? 'Item' }}: {{ $it['nama'] ?? '-' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        {{ $sesi->pakaian?->nama_baju ?? '-' }}
                                    @endif
                                </td>
                                <td>
                                    @if ($sesi->foto_kamera && str_contains($sesi->foto_kamera, '/'))
                                        <img src="{{ asset('storage/' . $sesi->foto_kamera) }}" alt="Foto Awal" style="height: 80px; border-radius: 6px;">
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($sesi->hasil_ai && str_contains($sesi->hasil_ai, '/'))
                                        <a href="{{ asset('storage/' . $sesi->hasil_ai) }}" target="_blank">
                                            <img src="{{ asset('storage/' . $sesi->hasil_ai) }}" alt="Hasil Try-On" style="height: 80px; border-radius: 6px;">
                                        </a>
                                    @else
                                        <span class="text-muted small">{{ $sesi->hasil_ai ?? '-' }}</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-success">{{ $sesi->status }}</span></td>
                                <td>{{ $sesi->catatan_kecocokan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
