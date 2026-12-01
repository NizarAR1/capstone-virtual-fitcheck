@extends('layouts.app')

@section('title', 'Kategori Pakaian — Virtual FitCheck')

@section('content')
<div class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Tambah Kategori Baju</div>
            <div class="card-body">
                <form method="POST" action="/kategori">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Jaket, Hoodie, Formal" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Simpan Kategori</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Daftar Kategori Pakaian</div>
            <div class="card-body">
                @if (count($kategoriList) === 0)
                    <p class="text-danger mb-0">Data tidak ditemukan.</p>
                @else
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Jumlah Pakaian Terkait</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kategoriList as $kat)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $kat->nama_kategori }}</td>
                                    <td>{{ $kat->pakaian_count }} baju</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection