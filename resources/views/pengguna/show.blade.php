@extends('layouts.app')

@section('title', 'Detail Pengguna — ' . $pengguna->nama)

@section('content')
@php
    $hasPhoto = !empty($pengguna->foto_tubuh) && str_contains($pengguna->foto_tubuh, '/');
@endphp

<div class="mb-3 fc-animate">
    <a href="/pengguna" class="btn btn-sm btn-fc-soft px-3">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Pengguna
    </a>
</div>

<div class="card mb-4 fc-animate fc-delay-1">
    <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-4">
        <div class="d-flex align-items-center gap-3">
            @if ($hasPhoto)
                <img src="{{ asset('storage/' . $pengguna->foto_tubuh) }}" alt="{{ $pengguna->nama }}"
                     class="rounded-circle object-fit-cover border shadow-sm" width="72" height="72"
                     style="cursor: zoom-in;"
                     data-zoom-img="{{ asset('storage/' . $pengguna->foto_tubuh) }}"
                     data-zoom-title="Foto Badan — {{ $pengguna->nama }}">
            @else
                <div class="fc-avatar-xs" style="width: 72px; height: 72px; font-size: 1.65rem;">
                    {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                </div>
            @endif
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h1 class="h4 fw-extrabold mb-0">{{ $pengguna->nama }}</h1>
                    <span class="badge rounded-pill text-uppercase" style="background: var(--fc-accent-soft); color: var(--fc-accent); font-size: 0.7rem;">
                        {{ $pengguna->role }}
                    </span>
                </div>
                <div class="small fc-muted mt-1">{{ $pengguna->email }}</div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <div class="px-4 py-2 rounded-4 border text-center" style="background: var(--fc-surface-soft);">
                <div class="small fc-muted">Riwayat Try-On</div>
                <div class="h4 fw-extrabold mb-0" style="color: var(--fc-accent);">{{ count($pengguna->sesiCoba) }}</div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 fc-animate fc-delay-2">
    <h2 class="h5 fw-bold mb-0">Lookbook Sesi Virtual Try-On</h2>
    <span class="badge rounded-pill px-3 py-2 border" style="background: var(--fc-surface); color: var(--fc-ink);">{{ count($pengguna->sesiCoba) }} Sesi</span>
</div>

@if (count($pengguna->sesiCoba) === 0)
    <div class="card fc-animate fc-delay-2">
        <div class="card-body text-center py-5">
            <i class="bi bi-images fs-1 fc-muted d-block mb-2"></i>
            <h6 class="fw-bold mb-1">Belum Ada Riwayat Try-On</h6>
            <p class="small fc-muted mb-0">Pengguna ini belum mencoba outfit di Studio AI.</p>
        </div>
    </div>
@else
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 fc-animate fc-delay-2">
        @foreach ($pengguna->sesiCoba as $sesi)
            @php
                $beforeUrl = ($sesi->foto_kamera && str_contains($sesi->foto_kamera, '/')) ? asset('storage/' . $sesi->foto_kamera) : '';
                $afterUrl = ($sesi->hasil_ai && str_contains($sesi->hasil_ai, '/')) ? asset('storage/' . $sesi->hasil_ai) : '';
                $itemSummary = !empty($sesi->daftar_item) && is_array($sesi->daftar_item)
                    ? collect($sesi->daftar_item)->pluck('nama')->filter()->implode(' + ')
                    : ($sesi->pakaian?->nama_baju ?? 'Outfit Try-On');
            @endphp
            <div class="col">
                <div class="card h-100 fc-card-hover overflow-hidden">
                    <div class="fc-media-frame">
                        @if ($afterUrl)
                            <img src="{{ $afterUrl }}" alt="{{ $itemSummary }}" style="cursor: zoom-in;"
                                 data-zoom-img="{{ $afterUrl }}" data-zoom-title="{{ $itemSummary }}">
                        @elseif ($beforeUrl)
                            <img src="{{ $beforeUrl }}" alt="{{ $itemSummary }}">
                        @endif

                        @if ($beforeUrl && $afterUrl)
                            <button type="button" class="fc-media-overlay-btn"
                                    data-open-ba
                                    data-before="{{ $beforeUrl }}"
                                    data-after="{{ $afterUrl }}"
                                    data-title="{{ $itemSummary }}"
                                    data-sub="{{ $pengguna->nama }}">
                                <i class="bi bi-layout-split me-1"></i>Before–After
                            </button>
                        @endif
                    </div>

                    <div class="card-body d-flex flex-column p-3">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            @if (!empty($sesi->daftar_item) && is_array($sesi->daftar_item))
                                @foreach ($sesi->daftar_item as $it)
                                    <span class="badge rounded-pill" style="background: var(--fc-accent-soft); color: var(--fc-accent); font-size: 0.7rem;">
                                        {{ $it['label'] ?? $it['slot'] ?? 'Item' }}: {{ $it['nama'] ?? '-' }}
                                    </span>
                                @endforeach
                            @else
                                <span class="badge rounded-pill" style="background: var(--fc-accent-soft); color: var(--fc-accent); font-size: 0.7rem;">
                                    {{ $sesi->pakaian?->nama_baju ?? 'Outfit' }}
                                </span>
                            @endif
                        </div>

                        <p class="small fc-muted mb-3 flex-grow-1">
                            {{ $sesi->catatan_kecocokan ?: 'Tidak ada catatan kecocokan.' }}
                        </p>

                        <div class="d-flex align-items-center justify-content-between pt-2 border-top gap-2">
                            <span class="badge rounded-pill" style="background: var(--fc-emerald-soft); color: var(--fc-emerald);">
                                {{ $sesi->status }}
                            </span>
                            @if ($afterUrl)
                                <a href="{{ $afterUrl }}" download class="btn btn-sm btn-fc-soft px-3">
                                    <i class="bi bi-download me-1"></i>Unduh
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
