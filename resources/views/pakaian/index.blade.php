@extends('layouts.app')

@section('title', 'Katalog Fashion — Virtual FitCheck')

@section('content')
{{-- Header & KPI Bento --}}
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 fc-animate">
    <div>
        <div class="d-inline-flex align-items-center gap-2 small fw-bold text-uppercase mb-1" style="color: var(--fc-accent); letter-spacing: 0.06em;">
            <i class="bi bi-bag-heart"></i> Marketplace Wardrobe
        </div>
        <h1 class="h3 fw-extrabold mb-1">Katalog Item Fashion</h1>
        <p class="fc-muted small mb-0">Simpan koleksi baju &amp; celana incaran dari marketplace untuk langsung dicoba di Studio AI.</p>
    </div>
    <a href="/sesi-coba" class="btn btn-sm btn-fc-primary px-3 py-2">
        <i class="bi bi-magic me-1"></i>Buka Studio AI
    </a>
</div>

<div class="row g-3 mb-4 fc-animate fc-delay-1">
    <div class="col-6">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center justify-content-between gap-2 p-3 p-md-4">
                <div>
                    <div class="small fw-semibold fc-muted">Total Koleksi</div>
                    <div class="h3 fw-extrabold mb-0 mt-1">{{ $totalBaju }} <span class="fs-6 fw-semibold fc-muted">Item</span></div>
                </div>
                <div class="fc-stat-icon" style="background: var(--fc-accent-soft); color: var(--fc-accent);">
                    <i class="bi bi-collection"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center justify-content-between gap-2 p-3 p-md-4">
                <div>
                    <div class="small fw-semibold fc-muted">Rata-Rata Harga</div>
                    <div class="h3 fw-extrabold mb-0 mt-1">Rp {{ number_format($rataHarga, 0, ',', '.') }}</div>
                </div>
                <div class="fc-stat-icon" style="background: var(--fc-emerald-soft); color: var(--fc-emerald);">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 align-items-start">
    {{-- Panel Kiri: Form Unggah Interaktif --}}
    <div class="col-lg-4 fc-animate fc-delay-2">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fc-step-badge"><i class="bi bi-plus-lg"></i></span>
                <span class="fw-bold">Unggah Item Baru</span>
            </div>
            <div class="card-body">
                <form method="POST" action="/pakaian" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Foto Item</label>
                        <div class="fc-dropzone py-3">
                            <input type="file" name="gambar_baju" id="katalogFileInput" accept="image/*" required>
                            <div id="katalogDropDefault">
                                <i class="bi bi-cloud-arrow-up fs-2 d-block mb-1" style="color: var(--fc-accent);"></i>
                                <div class="small fw-semibold">Klik atau seret foto baju di sini</div>
                                <div class="fc-muted" style="font-size: 0.72rem;">PNG, JPG, WEBP</div>
                            </div>
                            <div id="katalogDropPreview" class="d-none">
                                <img id="katalogPreviewImg" src="" alt="Preview" class="img-fluid rounded-3" style="max-height: 150px; object-fit: contain;">
                                <div class="small fw-semibold mt-2 text-truncate" id="katalogPreviewName"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Nama Item</label>
                        <input type="text" name="nama_baju" class="form-control form-control-sm" placeholder="Contoh: Hoodie Hitam Oversize" required>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Jenis Slot</label>
                            <select name="jenis_item" class="form-select form-select-sm" required>
                                @foreach ($jenisLabels as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Marketplace</label>
                            <select name="sumber_marketplace" class="form-select form-select-sm" required>
                                <option value="Shopee">Shopee</option>
                                <option value="Tokopedia">Tokopedia</option>
                                <option value="TikTok Shop">TikTok Shop</option>
                                <option value="Lazada">Lazada</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Harga (Rp)</label>
                            <input type="number" name="harga" class="form-control form-control-sm" value="100000" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Link Produk</label>
                            <input type="url" name="link_produk" class="form-control form-control-sm" placeholder="https://...">
                        </div>
                    </div>

                    @if ($kategoriList->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label small fw-semibold d-block mb-1">Kategori Gaya</label>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($kategoriList as $kat)
                                    <div class="fc-chip-check">
                                        <input type="checkbox" name="kategori_ids[]" value="{{ $kat->id }}" id="kat{{ $kat->id }}">
                                        <label for="kat{{ $kat->id }}">{{ $kat->nama_kategori }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-fc-primary w-100 py-2">
                        <i class="bi bi-upload me-1"></i>Unggah ke Katalog
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Panel Kanan: Filter + Visual Product Card Grid --}}
    <div class="col-lg-8 fc-animate fc-delay-3">
        {{-- Filter & Live Search Toolbar --}}
        <div class="card mb-3">
            <div class="card-body p-3">
                <form method="GET" action="/pakaian" class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search fc-muted"></i></span>
                            <input type="text" class="form-control border-start-0" placeholder="Cari cepat nama baju..."
                                   data-live-search=".catalog-card-item" data-live-empty="catalogEmptySearch">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="jenis_item" class="form-select form-select-sm">
                            <option value="">Semua Slot</option>
                            @foreach ($jenisLabels as $key => $label)
                                <option value="{{ $key }}" {{ request('jenis_item') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="marketplace" class="form-select form-select-sm">
                            <option value="">Semua Olshop</option>
                            <option value="Shopee" {{ request('marketplace') === 'Shopee' ? 'selected' : '' }}>Shopee</option>
                            <option value="Tokopedia" {{ request('marketplace') === 'Tokopedia' ? 'selected' : '' }}>Tokopedia</option>
                            <option value="TikTok Shop" {{ request('marketplace') === 'TikTok Shop' ? 'selected' : '' }}>TikTok Shop</option>
                            <option value="Lazada" {{ request('marketplace') === 'Lazada' ? 'selected' : '' }}>Lazada</option>
                            <option value="Upload Studio" {{ request('marketplace') === 'Upload Studio' ? 'selected' : '' }}>Upload Studio</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-fc-primary flex-grow-1">Filter</button>
                        @if (request('jenis_item') || request('marketplace'))
                            <a href="/pakaian" class="btn btn-sm btn-fc-soft" title="Reset"><i class="bi bi-x-lg"></i></a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        @if (count($pakaianList) === 0)
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-bag-x fs-1 fc-muted d-block mb-2"></i>
                    <h6 class="fw-bold mb-1">Belum Ada Item di Katalog</h6>
                    <p class="small fc-muted mb-0">Unggah foto pakaian dari marketplace menggunakan formulir di sebelah kiri.</p>
                </div>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 g-3">
                @foreach ($pakaianList as $item)
                    @php
                        $imgUrl = str_contains($item->gambar_baju, '/') ? asset('storage/' . $item->gambar_baju) : '';
                    @endphp
                    <div class="col catalog-card-item" data-search-text="{{ $item->nama_baju }} {{ $item->label_jenis }} {{ $item->sumber_marketplace }} {{ $item->pengguna?->nama }}">
                        <div class="card h-100 fc-card-hover overflow-hidden">
                            <div class="fc-media-frame is-contain" style="aspect-ratio: 4 / 3;">
                                @if ($imgUrl)
                                    <img src="{{ $imgUrl }}" alt="{{ $item->nama_baju }}" style="cursor: zoom-in;"
                                         data-zoom-img="{{ $imgUrl }}" data-zoom-title="{{ $item->nama_baju }}">
                                @else
                                    <div class="h-100 d-flex align-items-center justify-content-center fc-muted small">{{ $item->gambar_baju }}</div>
                                @endif
                                <span class="badge rounded-pill position-absolute top-0 start-0 m-2 px-2 py-1"
                                      style="background: var(--fc-surface); color: var(--fc-ink); border: 1px solid var(--fc-border); font-size: 0.7rem;">
                                    {{ $item->sumber_marketplace }}
                                </span>
                                <span class="badge rounded-pill position-absolute top-0 end-0 m-2 px-2 py-1"
                                      style="background: var(--fc-accent-soft); color: var(--fc-accent); font-size: 0.7rem;">
                                    {{ $item->label_jenis }}
                                </span>
                            </div>

                            <div class="card-body d-flex flex-column p-3">
                                <h6 class="fw-bold mb-1 text-truncate" title="{{ $item->nama_baju }}">{{ $item->nama_baju }}</h6>
                                <div class="fw-extrabold mb-2" style="color: var(--fc-accent);">
                                    Rp {{ number_format($item->harga, 0, ',', '.') }}
                                </div>

                                @if ($item->kategori && $item->kategori->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        @foreach ($item->kategori as $kat)
                                            <span class="badge rounded-pill border" style="background: var(--fc-surface-soft); color: var(--fc-ink-soft); font-size: 0.68rem;">
                                                {{ $kat->nama_kategori }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="small fc-muted mb-3">
                                    <i class="bi bi-person me-1"></i>{{ $item->pengguna?->nama ?? '-' }}
                                </div>

                                <div class="mt-auto d-flex gap-2">
                                    <a href="/sesi-coba" class="btn btn-sm btn-fc-primary flex-grow-1">
                                        <i class="bi bi-magic me-1"></i>Coba di Studio
                                    </a>
                                    @if ($item->link_produk)
                                        <a href="{{ $item->link_produk }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-fc-soft px-2" title="Buka Link Marketplace">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="catalogEmptySearch" class="card d-none mt-3">
                <div class="card-body text-center py-4 fc-muted small">
                    Tidak ada item yang cocok dengan pencarian Anda.
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    const katalogFileInput = document.getElementById('katalogFileInput');
    const katalogDropDefault = document.getElementById('katalogDropDefault');
    const katalogDropPreview = document.getElementById('katalogDropPreview');
    const katalogPreviewImg = document.getElementById('katalogPreviewImg');
    const katalogPreviewName = document.getElementById('katalogPreviewName');

    if (katalogFileInput) {
        katalogFileInput.addEventListener('change', () => {
            if (katalogFileInput.files && katalogFileInput.files[0]) {
                katalogPreviewImg.src = URL.createObjectURL(katalogFileInput.files[0]);
                katalogPreviewName.textContent = katalogFileInput.files[0].name;
                katalogDropDefault.classList.add('d-none');
                katalogDropPreview.classList.remove('d-none');
            }
        });
    }
</script>
@endsection
