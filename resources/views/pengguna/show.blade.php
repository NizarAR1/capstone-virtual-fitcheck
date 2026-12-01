@extends('layouts.app')

@section('title', 'Detail Pengguna: ' . $pengguna->nama . ' — Virtual FitCheck')

@section('content')
<div class="mb-3">
    <a href="{{ route('pengguna.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengguna
    </a>
</div>

<!-- Profil Pengguna (FR-03) -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            @if ($pengguna->foto_tubuh)
                <img src="{{ asset('storage/' . $pengguna->foto_tubuh) }}" alt="{{ $pengguna->nama }}" class="rounded-circle object-fit-cover border" width="72" height="72">
            @else
                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold fs-3" style="width: 72px; height: 72px;">
                    {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                </div>
            @endif
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h1 class="h4 fw-bold mb-0">{{ $pengguna->nama }}</h1>
                    <span class="badge {{ $pengguna->role === 'admin' ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info-emphasis' }} text-uppercase">
                        {{ $pengguna->role }}
                    </span>
                </div>
                <p class="text-muted mb-0">{{ $pengguna->email }}</p>
            </div>
        </div>

        <div class="d-flex gap-3">
            <div class="px-3 py-2 bg-light rounded border text-center">
                <div class="small text-muted">Total Pakaian</div>
                <div class="h5 fw-bold mb-0 text-primary">{{ $pengguna->pakaian_count }}</div>
            </div>
            <div class="px-3 py-2 bg-light rounded border text-center">
                <div class="small text-muted">Total Sesi Try-On</div>
                <div class="h5 fw-bold mb-0 text-success">{{ $pengguna->sesi_coba_count }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Koleksi Pakaian yang Diunggah Pengguna -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-bag-check me-2 text-primary"></i>Pakaian Diunggah</h5>
        <a href="{{ route('pakaian.index') }}" class="btn btn-sm btn-outline-primary">Buka Katalog Baju</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Foto</th>
                        <th>Nama Baju</th>
                        <th>Marketplace</th>
                        <th>Kategori Gaya</th>
                        <th>Harga</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengguna->pakaian as $baju)
                        <tr>
                            <td class="ps-3">
                                <img src="{{ asset('storage/' . $baju->gambar_baju) }}" alt="{{ $baju->nama_baju }}" class="history-thumb object-fit-contain p-1">
                            </td>
                            <td class="fw-semibold">{{ $baju->nama_baju }}</td>
                            <td><span class="badge bg-secondary-subtle text-dark">{{ $baju->sumber_marketplace }}</span></td>
                            <td>
                                @forelse ($baju->kategori as $kat)
                                    <span class="badge bg-info-subtle text-info-emphasis">{{ $kat->nama_kategori }}</span>
                                @empty
                                    <span class="text-muted small">-</span>
                                @endforelse
                            </td>
                            <td>Rp {{ number_format($baju->harga, 0, ',', '.') }}</td>
                            <td class="text-end pe-3">
                                <a href="{{ route('sesi-coba.index', ['pakaian_id' => $baju->id]) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-camera me-1"></i> Coba
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Pengguna ini belum mengunggah pakaian dari marketplace.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Riwayat Sesi Try-On (Eager Loading Bersarang: sesiCoba.pakaian.kategori) -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-success"></i>Riwayat Sesi Virtual Try-On</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Waktu</th>
                        <th>Detail Baju &amp; Kategori</th>
                        <th>Foto Kamera</th>
                        <th>Hasil Try-On</th>
                        <th>Status</th>
                        <th class="pe-3">Catatan Kecocokan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengguna->sesiCoba as $sesi)
                        <tr>
                            <td class="ps-3 small text-muted">{{ $sesi->created_at?->format('d M Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $sesi->pakaian->nama_baju }}</div>
                                <div class="small text-muted mb-1">{{ $sesi->pakaian->sumber_marketplace }}</div>
                                @foreach ($sesi->pakaian->kategori as $kat)
                                    <span class="badge bg-info-subtle text-info-emphasis">{{ $kat->nama_kategori }}</span>
                                @endforeach
                            </td>
                            <td>
                                <img src="{{ asset('storage/' . $sesi->foto_kamera) }}" alt="Foto Kamera" class="history-thumb">
                            </td>
                            <td>
                                @if ($sesi->hasil_ai)
                                    <img src="{{ asset('storage/' . $sesi->hasil_ai) }}" alt="Hasil Try-On" class="history-thumb">
                                @else
                                    <span class="text-muted small">Belum tersedia</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $sesi->status === 'selesai_ai' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $sesi->status === 'selesai_ai' ? 'AI IDM-VTON' : 'Canvas 2D Fallback' }}
                                </span>
                            </td>
                            <td class="pe-3">{{ $sesi->catatan_kecocokan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-camera-video-off fs-1 d-block mb-2"></i>
                                Pengguna ini belum memiliki riwayat sesi virtual try-on.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
