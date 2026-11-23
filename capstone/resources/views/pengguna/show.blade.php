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

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Riwayat Sesi Coba Baju</div>
    <div class="card-body">
        @if (count($pengguna->sesiCoba) === 0)
            <p class="text-danger mb-0">Data tidak ditemukan. Pengguna ini belum memiliki riwayat coba baju.</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Baju Dicoba</th>
                            <th>Kategori</th>
                            <th>Marketplace</th>
                            <th>Hasil Try-On</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengguna->sesiCoba as $sesi)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $sesi->pakaian->nama_baju }}</td>
                                <td>
                                    @forelse ($sesi->pakaian->kategori as $kat)
                                        <span class="badge bg-info text-dark">{{ $kat->nama_kategori }}</span>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                </td>
                                <td>{{ $sesi->pakaian->sumber_marketplace }}</td>
                                <td>
                                    @if ($sesi->hasil_ai && str_contains($sesi->hasil_ai, '/'))
                                        <img src="{{ asset('storage/' . $sesi->hasil_ai) }}" alt="Hasil Try-On" style="height: 80px; border-radius: 6px;">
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