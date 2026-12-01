@extends('layouts.app')

@section('title', 'Master Kategori Pakaian — Virtual FitCheck')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1"><i class="bi bi-tags-fill text-primary me-2"></i>Master Kategori Gaya Pakaian</h1>
    <p class="text-muted mb-0">Kelola daftar kategori gaya untuk pelabelan multi-kategori pada katalog baju marketplace.</p>
</div>

<div class="row g-4">
    <!-- Form Tambah Kategori (FR-05) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-plus-circle me-2 text-primary"></i>Tambah Kategori Baru</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('kategori.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="nama_kategori" class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" id="nama_kategori" name="nama_kategori" class="form-control @error('nama_kategori') is-invalid @enderror" value="{{ old('nama_kategori') }}" placeholder="Contoh: Streetwear, Vintage, Batik" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Kategori
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Kategori & Agregasi Jumlah Pakaian (FR-04) -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-grid me-2 text-primary"></i>Daftar Master Kategori</h5>
                <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $kategoriList->count() }} Kategori</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>Nama Kategori</th>
                                <th class="text-center">Jumlah Pakaian Terkait</th>
                                <th class="text-end pe-3">Dibuat Pada</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($kategoriList as $index => $kategori)
                                <tr>
                                    <td class="ps-3 text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info-emphasis fs-6 fw-semibold">
                                            {{ $kategori->nama_kategori }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border px-3 py-2">
                                            {{ $kategori->pakaian_count }} Baju
                                        </span>
                                    </td>
                                    <td class="text-end pe-3 text-muted small">
                                        {{ $kategori->created_at?->format('d M Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i class="bi bi-tags fs-1 d-block mb-2"></i>
                                        Belum ada data kategori pakaian. Silakan tambahkan melalui formulir di samping.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
