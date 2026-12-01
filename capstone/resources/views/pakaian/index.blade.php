@extends('layouts.app')

@section('title', 'Katalog Baju Marketplace — Virtual FitCheck')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm bg-white p-3">
            <div class="text-muted small">Total Baju di Katalog</div>
            <div class="fs-4 fw-bold">{{ $totalBaju }} Baju</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm bg-white p-3">
            <div class="text-muted small">Rata-Rata Harga Baju</div>
            <div class="fs-4 fw-bold">Rp {{ number_format($rataHarga, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Unggah Gambar Baju Marketplace</div>
            <div class="card-body">
                <form method="POST" action="/pakaian" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Pengunggah (Pengguna)</label>
                        <select name="pengguna_id" class="form-select" required>
                            @foreach ($penggunaList as $u)
                                <option value="{{ $u->id }}">{{ $u->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nama Baju</label>
                        <input type="text" name="nama_baju" class="form-control" placeholder="Contoh: Kaos Oversize Hitam" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Sumber Marketplace</label>
                        <select name="sumber_marketplace" class="form-select" required>
                            <option value="Shopee">Shopee</option>
                            <option value="Tokopedia">Tokopedia</option>
                            <option value="TikTok Shop">TikTok Shop</option>
                            <option value="Lazada">Lazada</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Link Produk (Opsional)</label>
                        <input type="url" name="link_produk" class="form-control" placeholder="https://...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number" name="harga" class="form-control" value="100000" min="0" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Foto Baju (PNG transparan / latar putih)</label>
                        <input type="file" name="gambar_baju" class="form-control" accept="image/*" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label d-block">Kategori (Bisa pilih lebih dari satu)</label>
                        @foreach ($kategoriList as $kat)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="kategori_ids[]" value="{{ $kat->id }}" id="kat{{ $kat->id }}">
                                <label class="form-check-label" for="kat{{ $kat->id }}">{{ $kat->nama_kategori }}</label>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-success w-100">Unggah Baju</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-bold">Daftar Baju Tersimpan</span>
                <form method="GET" action="/pakaian" class="d-flex gap-2">
                    <select name="marketplace" class="form-select form-select-sm">
                        <option value="">Semua Marketplace</option>
                        <option value="Shopee" {{ request('marketplace') === 'Shopee' ? 'selected' : '' }}>Shopee</option>
                        <option value="Tokopedia" {{ request('marketplace') === 'Tokopedia' ? 'selected' : '' }}>Tokopedia</option>
                        <option value="TikTok Shop" {{ request('marketplace') === 'TikTok Shop' ? 'selected' : '' }}>TikTok Shop</option>
                        <option value="Lazada" {{ request('marketplace') === 'Lazada' ? 'selected' : '' }}>Lazada</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                </form>
            </div>
            <div class="card-body">
                @if (count($pakaianList) === 0)
                    <p class="text-danger mb-0">Data tidak ditemukan.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Gambar</th>
                                    <th>Nama Baju</th>
                                    <th>Kategori</th>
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
                                        <td>
                                            @forelse ($item->kategori as $kat)
                                                <span class="badge bg-info text-dark">{{ $kat->nama_kategori }}</span>
                                            @empty
                                                <span class="text-muted">-</span>
                                            @endforelse
                                        </td>
                                        <td>{{ $item->sumber_marketplace }}</td>
                                        <td>Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                        <td>{{ $item->pengguna->nama }}</td>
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