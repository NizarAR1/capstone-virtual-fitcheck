@extends('layouts.app')

@section('title', 'Katalog Baju Marketplace — Virtual FitCheck')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-bag-heart-fill text-primary me-2"></i>Katalog Baju Marketplace</h1>
        <p class="text-muted mb-0">Unggah foto pakaian dari marketplace favorit dan kelompokkan dengan banyak kategori gaya.</p>
    </div>
</div>

<!-- Ringkasan Statistik Katalog (FR-08) -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Baju {{ $selectedMarketplace ? '(' . $selectedMarketplace . ')' : 'Semua Marketplace' }}</div>
                    <div class="display-6 fw-bold text-primary mt-1">{{ $totalBaju }}</div>
                </div>
                <div class="rounded-circle bg-primary-subtle text-primary p-3 fs-3">
                    <i class="bi bi-collection"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Rata-rata Harga Baju</div>
                    <div class="display-6 fw-bold text-success mt-1">Rp {{ number_format($rataRataHarga, 0, ',', '.') }}</div>
                </div>
                <div class="rounded-circle bg-success-subtle text-success p-3 fs-3">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Form Unggah Gambar Baju & Multi-Kategori (FR-06 & FR-07) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-cloud-upload me-2 text-primary"></i>Unggah Baju Marketplace</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('pakaian.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="pengguna_id" class="form-label fw-semibold">Pengunggah <span class="text-danger">*</span></label>
                        <select id="pengguna_id" name="pengguna_id" class="form-select" required>
                            <option value="">-- Pilih Pengguna --</option>
                            @foreach ($penggunaList as $pengguna)
                                <option value="{{ $pengguna->id }}" {{ old('pengguna_id') == $pengguna->id ? 'selected' : '' }}>
                                    {{ $pengguna->nama }} ({{ $pengguna->role }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="nama_baju" class="form-label fw-semibold">Nama Baju <span class="text-danger">*</span></label>
                        <input type="text" id="nama_baju" name="nama_baju" class="form-control" value="{{ old('nama_baju') }}" placeholder="Contoh: Kemeja Linen Oversize" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="sumber_marketplace" class="form-label fw-semibold">Marketplace <span class="text-danger">*</span></label>
                            <select id="sumber_marketplace" name="sumber_marketplace" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                @foreach ($marketplaceList as $mp)
                                    <option value="{{ $mp }}" {{ old('sumber_marketplace') === $mp ? 'selected' : '' }}>{{ $mp }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="harga" class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                            <input type="number" id="harga" name="harga" min="0" class="form-control" value="{{ old('harga', 0) }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="link_produk" class="form-label fw-semibold">Link Produk (Opsional)</label>
                        <input type="url" id="link_produk" name="link_produk" class="form-control" value="{{ old('link_produk') }}" placeholder="https://shopee.co.id/...">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block">Kategori Gaya (Multi-Kategori) <span class="text-danger">*</span></label>
                        @if ($kategoriList->isEmpty())
                            <div class="alert alert-warning small mb-0">
                                Belum ada kategori. <a href="{{ route('kategori.index') }}">Buat kategori dulu</a>.
                            </div>
                        @else
                            <div class="border rounded p-2 bg-light" style="max-height: 150px; overflow-y: auto;">
                                @foreach ($kategoriList as $kat)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kategori_ids[]" value="{{ $kat->id }}" id="kat_{{ $kat->id }}"
                                            {{ in_array($kat->id, old('kategori_ids', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="kat_{{ $kat->id }}">{{ $kat->nama_kategori }}</label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="gambar_baju" class="form-label fw-semibold">Foto Baju <span class="text-danger">*</span></label>
                        <input type="file" id="gambar_baju" name="gambar_baju" class="form-control" accept="image/png,image/jpeg,image/webp" required>
                        <div class="form-text">PNG, JPG, JPEG, atau WEBP (maksimal 4 MB).</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-upload me-1"></i> Unggah ke Katalog
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Katalog & Filter Marketplace (FR-08) -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
                <span class="fw-semibold small text-muted"><i class="bi bi-funnel me-1"></i> Filter Marketplace:</span>
                <div class="d-flex flex-wrap gap-1">
                    <a href="{{ route('pakaian.index') }}" class="btn btn-sm {{ !$selectedMarketplace ? 'btn-dark' : 'btn-outline-secondary' }}">Semua</a>
                    @foreach ($marketplaceList as $mp)
                        <a href="{{ route('pakaian.index', ['marketplace' => $mp]) }}" class="btn btn-sm {{ $selectedMarketplace === $mp ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $mp }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        @if ($pakaianList->isEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-bag-x fs-1 d-block mb-2"></i>
                    @if ($selectedMarketplace)
                        Belum ada pakaian dari marketplace <strong>{{ $selectedMarketplace }}</strong>.
                    @else
                        Katalog pakaian masih kosong. Silakan unggah foto baju melalui formulir di samping.
                    @endif
                </div>
            </div>
        @else
            <div class="row g-3">
                @foreach ($pakaianList as $baju)
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100 card-hover overflow-hidden">
                            <img src="{{ asset('storage/' . $baju->gambar_baju) }}" class="garment-thumb" alt="{{ $baju->nama_baju }}">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h6 class="fw-bold mb-0">{{ $baju->nama_baju }}</h6>
                                    <span class="badge bg-dark-subtle text-dark">{{ $baju->sumber_marketplace }}</span>
                                </div>
                                <div class="text-primary fw-bold mb-2">Rp {{ number_format($baju->harga, 0, ',', '.') }}</div>

                                <div class="mb-2">
                                    @foreach ($baju->kategori as $kat)
                                        <span class="badge bg-info-subtle text-info-emphasis">{{ $kat->nama_kategori }}</span>
                                    @endforeach
                                </div>

                                <div class="small text-muted mb-3">
                                    Diunggah oleh:
                                    <a href="{{ route('pengguna.show', $baju->pengguna->id) }}" class="text-decoration-none fw-semibold">
                                        {{ $baju->pengguna->nama }}
                                    </a>
                                </div>

                                <div class="mt-auto d-flex gap-2">
                                    <a href="{{ route('sesi-coba.index', ['pakaian_id' => $baju->id]) }}" class="btn btn-sm btn-primary flex-grow-1">
                                        <i class="bi bi-camera me-1"></i> Coba di Studio
                                    </a>
                                    @if ($baju->link_produk)
                                        <a href="{{ $baju->link_produk }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary" title="Buka Link Produk">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
