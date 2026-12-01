@extends('layouts.app')

@section('title', 'Manajemen Pengguna — Virtual FitCheck')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-people-fill text-primary me-2"></i>Manajemen Pengguna</h1>
        <p class="text-muted mb-0">Kelola profil pengguna dan pantau aktivitas unggahan serta riwayat sesi virtual try-on.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Form Tambah Pengguna (FR-02) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Pengguna Baru</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('pengguna.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama') }}" placeholder="Contoh: Siti Rahma" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="contoh@email.com" required>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold">Peran (Role) <span class="text-danger">*</span></label>
                        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                            <option value="user" {{ old('role', 'user') === 'user' ? 'selected' : '' }}>User (Pembeli)</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin (Pengelola)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="foto_tubuh" class="form-label fw-semibold">Foto Tubuh Referensi (Opsional)</label>
                        <input type="file" id="foto_tubuh" name="foto_tubuh" class="form-control @error('foto_tubuh') is-invalid @enderror" accept="image/png,image/jpeg,image/webp">
                        <div class="form-text">Format PNG/JPG/WEBP maksimal 4 MB.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Pengguna
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar & Statistik Pengguna (FR-01) -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-list-ul me-2 text-primary"></i>Daftar Pengguna (Urut Abjad)</h5>
                <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $penggunaList->count() }} Pengguna</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>Nama &amp; Email</th>
                                <th>Role</th>
                                <th class="text-center">Pakaian Diunggah</th>
                                <th class="text-center">Sesi Try-On</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($penggunaList as $index => $pengguna)
                                <tr>
                                    <td class="ps-3 text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if ($pengguna->foto_tubuh)
                                                <img src="{{ asset('storage/' . $pengguna->foto_tubuh) }}" alt="{{ $pengguna->nama }}" class="rounded-circle object-fit-cover border" width="40" height="40">
                                            @else
                                                <div class="rounded-circle bg-secondary-subtle text-secondary d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                                    {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                                                </div>
                                            @endif
                                            <div>
                                                <a href="{{ route('pengguna.show', $pengguna->id) }}" class="fw-semibold text-decoration-none text-dark">
                                                    {{ $pengguna->nama }}
                                                </a>
                                                <div class="small text-muted">{{ $pengguna->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $pengguna->role === 'admin' ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info-emphasis' }} text-uppercase">
                                            {{ $pengguna->role }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border">{{ $pengguna->pakaian_count }} Baju</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border">{{ $pengguna->sesi_coba_count }} Sesi</span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('pengguna.show', $pengguna->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i> Detail Riwayat
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-person-x fs-1 d-block mb-2"></i>
                                        Belum ada data pengguna di database. Silakan tambahkan pengguna melalui formulir di samping.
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
