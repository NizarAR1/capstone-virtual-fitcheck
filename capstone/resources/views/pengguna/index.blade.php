@extends('layouts.app')

@section('title', 'Daftar Pengguna — Virtual FitCheck')

@section('content')
<div class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Tambah Pengguna Baru</div>
            <div class="card-body">
                <form method="POST" action="/pengguna">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Peran (Role)</label>
                        <select name="role" class="form-select">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Simpan Pengguna</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Daftar Pengguna</div>
            <div class="card-body">
                @if (count($penggunaList) === 0)
                    <p class="text-danger mb-0">Data tidak ditemukan.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Baju Diunggah</th>
                                    <th>Sesi Coba</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($penggunaList as $pengguna)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $pengguna->nama }}</td>
                                        <td>{{ $pengguna->email }}</td>
                                        <td><span class="badge bg-secondary">{{ $pengguna->role }}</span></td>
                                        <td>{{ $pengguna->pakaian_count }}</td>
                                        <td>{{ $pengguna->sesi_coba_count }}</td>
                                        <td>
                                            <a href="/pengguna/{{ $pengguna->id }}" class="btn btn-sm btn-outline-primary">
                                                Riwayat Coba
                                            </a>
                                        </td>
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