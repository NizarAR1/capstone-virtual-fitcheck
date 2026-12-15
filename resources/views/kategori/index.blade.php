@extends('layouts.app')

@section('title', 'Kategori Pakaian — Virtual FitCheck')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 fc-animate">
    <div>
        <div class="d-inline-flex align-items-center gap-2 small fw-bold text-uppercase mb-1" style="color: var(--fc-accent); letter-spacing: 0.06em;">
            <i class="bi bi-grid"></i> Style Taxonomy
        </div>
        <h1 class="h3 fw-extrabold mb-1">Kategori Pakaian</h1>
        <p class="fc-muted small mb-0">Kelompokkan gaya pakaian agar katalog mudah ditelusuri dan dipadukan.</p>
    </div>
    <span class="badge rounded-pill px-3 py-2 border" style="background: var(--fc-surface); color: var(--fc-ink);">
        {{ count($kategoriList) }} Kategori Terdaftar
    </span>
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-4 fc-animate fc-delay-1">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fc-step-badge"><i class="bi bi-plus-lg"></i></span>
                <span class="fw-bold">Tambah Kategori</span>
            </div>
            <div class="card-body">
                <form method="POST" action="/kategori">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori Gaya</label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Streetwear, Formal, Vintage" required>
                    </div>
                    <button type="submit" class="btn btn-fc-primary w-100 py-2">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Kategori
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8 fc-animate fc-delay-2">
        <div class="card mb-3">
            <div class="card-body p-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search fc-muted"></i></span>
                    <input type="text" class="form-control border-start-0" placeholder="Cari kategori gaya..."
                           data-live-search=".kat-card-item" data-live-empty="katEmptySearch">
                </div>
            </div>
        </div>

        @if (count($kategoriList) === 0)
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-tags fs-1 fc-muted d-block mb-2"></i>
                    <h6 class="fw-bold mb-1">Belum Ada Kategori</h6>
                    <p class="small fc-muted mb-0">Tambahkan kategori gaya pertama Anda di panel sebelah kiri.</p>
                </div>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 g-3">
                @foreach ($kategoriList as $kat)
                    <div class="col kat-card-item" data-search-text="{{ $kat->nama_kategori }}">
                        <div class="card h-100 fc-card-hover">
                            <div class="card-body d-flex align-items-center justify-content-between gap-3 p-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="fc-stat-icon" style="width: 44px; height: 44px; background: var(--fc-accent-soft); color: var(--fc-accent);">
                                        <i class="bi bi-tag-fill"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold">{{ $kat->nama_kategori }}</div>
                                        <div class="small fc-muted">Kategori #{{ $loop->iteration }}</div>
                                    </div>
                                </div>
                                <a href="/pakaian" class="badge rounded-pill text-decoration-none px-3 py-2"
                                   style="background: var(--fc-emerald-soft); color: var(--fc-emerald);">
                                    {{ $kat->pakaian_count }} Item
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="katEmptySearch" class="card d-none mt-3">
                <div class="card-body text-center py-4 fc-muted small">
                    Kategori tidak ditemukan.
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
