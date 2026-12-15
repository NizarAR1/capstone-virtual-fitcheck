@extends('layouts.app')

@section('title', 'Katalog Item Fashion — Virtual FitCheck')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm bg-white p-3">
            <div class="text-muted small">Total Item di Katalog</div>
            <div class="fs-4 fw-bold">{{ $totalBaju }} Item</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm bg-white p-3">
            <div class="text-muted small">Rata-Rata Harga Item</div>
            <div class="fs-4 fw-bold">Rp {{ number_format($rataHarga, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">Unggah Item Fashion Marketplace</div>
            <div class="card-body">
                <form method="POST" action="/pakaian" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama Item</label>
                        <input type="text" name="nama_baju" class="form-control form-control-sm" placeholder="Contoh: Sneakers Putih / Hoodie Hitam" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Slot Jenis Item</label>
                        <select name="jenis_item" class="form-select form-select-sm" required>
                            @foreach ($jenisLabels as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Sumber Marketplace</label>
                        <select name="sumber_marketplace" class="form-select form-select-sm" required>
                            <option value="Shopee">Shopee</option>
                            <option value="Tokopedia">Tokopedia</option>
                            <option value="TikTok Shop">TikTok Shop</option>
                            <option value="Lazada">Lazada</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-muted">Link Produk (Opsional)</label>
                        <input type="url" name="link_produk" class="form-control form-control-sm" placeholder="https://...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Harga (Rp)</label>
                        <input type="number" name="harga" class="form-control form-control-sm" value="100000" min="0" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Foto Item (Baju/Celana/Sepatu/Topi/Aksesoris)</label>
                        <input type="file" name="gambar_baju" class="form-control form-control-sm" accept="image/*" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small d-block">Kategori (Opsional)</label>
                        @foreach ($kategoriList as $kat)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="kategori_ids[]" value="{{ $kat->id }}" id="kat{{ $kat->id }}">
                                <label class="form-check-label small" for="kat{{ $kat->id }}">{{ $kat->nama_kategori }}</label>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">Unggah ke Katalog</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-bold">Daftar Item Tersimpan</span>
                <form method="GET" action="/pakaian" class="d-flex flex-wrap gap-2">
                    <select name="jenis_item" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Semua Slot Item</option>
                        @foreach ($jenisLabels as $key => $label)
                            <option value="{{ $key }}" {{ request('jenis_item') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="marketplace" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Semua Marketplace</option>
                        <option value="Shopee" {{ request('marketplace') === 'Shopee' ? 'selected' : '' }}>Shopee</option>
                        <option value="Tokopedia" {{ request('marketplace') === 'Tokopedia' ? 'selected' : '' }}>Tokopedia</option>
                        <option value="TikTok Shop" {{ request('marketplace') === 'TikTok Shop' ? 'selected' : '' }}>TikTok Shop</option>
                        <option value="Lazada" {{ request('marketplace') === 'Lazada' ? 'selected' : '' }}>Lazada</option>
                        <option value="Upload Studio" {{ request('marketplace') === 'Upload Studio' ? 'selected' : '' }}>Upload Studio</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                </form>
            </div>
            <div class="card-body">
                @if (count($pakaianList) === 0)
                    <p class="text-muted mb-0">Data tidak ditemukan.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Gambar</th>
                                    <th>Nama Item</th>
                                    <th>Jenis Slot</th>
                                    <th>Marketplace</th>
                                    <th>Harga</th>
                                    <th>Pengunggah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pakaianList as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            @if (str_contains($item->gambar_baju, '/'))
                                                <img src="{{ asset('storage/' . $item->gambar_baju) }}" alt="{{ $item->nama_baju }}" style="height: 60px; border-radius: 6px;">
                                            @else
                                                <span class="text-muted small">{{ $item->gambar_baju }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $item->nama_baju }}</div>
                                            @if ($item->link_produk)
                                                <a href="{{ $item->link_produk }}" target="_blank" class="small">Lihat di Olshop</a>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-secondary-subtle text-secondary-emphasis border">{{ $item->label_jenis }}</span></td>
                                        <td>{{ $item->sumber_marketplace }}</td>
                                        <td>Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                        <td>{{ $item->pengguna?->nama ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
