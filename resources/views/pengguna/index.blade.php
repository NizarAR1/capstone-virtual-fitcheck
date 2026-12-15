@extends('layouts.app')

@section('title', 'Daftar Pengguna — Virtual FitCheck')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 fc-animate">
    <div>
        <div class="d-inline-flex align-items-center gap-2 small fw-bold text-uppercase mb-1" style="color: var(--fc-accent); letter-spacing: 0.06em;">
            <i class="bi bi-people"></i> User Directory
        </div>
        <h1 class="h3 fw-extrabold mb-1">Manajemen Pengguna</h1>
        <p class="fc-muted small mb-0">Kelola akun pengguna serta pantau jumlah koleksi baju dan riwayat Try-On.</p>
    </div>
    <span class="badge rounded-pill px-3 py-2 border" style="background: var(--fc-surface); color: var(--fc-ink);">
        {{ count($penggunaList) }} Pengguna
    </span>
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-4 fc-animate fc-delay-1">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fc-step-badge"><i class="bi bi-person-plus"></i></span>
                <span class="fw-bold">Tambah Pengguna Baru</span>
            </div>
            <div class="card-body">
                <form method="POST" action="/pengguna">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Peran (Role)</label>
                        <select name="role" class="form-select">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-fc-primary w-100 py-2">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Pengguna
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
                    <input type="text" class="form-control border-start-0" placeholder="Cari nama atau email pengguna..."
                           data-live-search=".user-card-item" data-live-empty="userEmptySearch">
                </div>
            </div>
        </div>

        @if (count($penggunaList) === 0)
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-person-x fs-1 fc-muted d-block mb-2"></i>
                    <h6 class="fw-bold mb-1">Belum Ada Data Pengguna</h6>
                    <p class="small fc-muted mb-0">Tambahkan pengguna baru dari panel sebelah kiri.</p>
                </div>
            </div>
        @else
            <div class="row row-cols-1 row-cols-md-2 g-3">
                @foreach ($penggunaList as $pengguna)
                    @php
                        $hasPhoto = !empty($pengguna->foto_tubuh) && str_contains($pengguna->foto_tubuh, '/');
                    @endphp
                    <div class="col user-card-item" data-search-text="{{ $pengguna->nama }} {{ $pengguna->email }} {{ $pengguna->role }}">
                        <div class="card h-100 fc-card-hover">
                            <div class="card-body d-flex flex-column p-3">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        @if ($hasPhoto)
                                            <img src="{{ asset('storage/' . $pengguna->foto_tubuh) }}" alt="{{ $pengguna->nama }}"
                                                 class="rounded-circle object-fit-cover border flex-shrink-0" width="44" height="44">
                                        @else
                                            <div class="fc-avatar-xs" style="width: 44px; height: 44px; font-size: 1rem;">
                                                {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="overflow-hidden">
                                            <div class="fw-bold text-truncate">{{ $pengguna->nama }}</div>
                                            <div class="small fc-muted text-truncate">{{ $pengguna->email }}</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill text-uppercase"
                                          style="background: {{ $pengguna->role === 'admin' ? 'var(--fc-accent-soft)' : 'var(--fc-surface-soft)' }}; color: {{ $pengguna->role === 'admin' ? 'var(--fc-accent)' : 'var(--fc-muted)' }}; font-size: 0.66rem;">
                                        {{ $pengguna->role }}
                                    </span>
                                </div>

                                <div class="row g-2 mb-3 text-center">
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 border" style="background: var(--fc-surface-soft);">
                                            <div class="fw-extrabold">{{ $pengguna->pakaian_count }}</div>
                                            <div class="fc-muted" style="font-size: 0.72rem;">Item Baju</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 border" style="background: var(--fc-surface-soft);">
                                            <div class="fw-extrabold">{{ $pengguna->sesi_coba_count }}</div>
                                            <div class="fc-muted" style="font-size: 0.72rem;">Sesi Try-On</div>
                                        </div>
                                    </div>
                                </div>

                                <a href="/pengguna/{{ $pengguna->id }}" class="btn btn-sm btn-fc-soft w-100 mt-auto">
                                    <i class="bi bi-clock-history me-1"></i>Lihat Riwayat Try-On
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="userEmptySearch" class="card d-none mt-3">
                <div class="card-body text-center py-4 fc-muted small">
                    Pengguna tidak ditemukan.
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
