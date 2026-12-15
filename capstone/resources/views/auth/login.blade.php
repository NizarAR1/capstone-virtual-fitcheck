@extends('layouts.app')

@section('title', 'Masuk — Virtual FitCheck')

@section('content')
<div class="row justify-content-center my-4">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0" style="color: #0F766E;">Masuk ke Virtual FitCheck</h5>
                <div class="small text-muted">Gunakan foto badan profil Anda untuk mencoba baju, celana, sepatu, topi &amp; aksesoris sekaligus.</div>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/login">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="email">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="password">Password</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label small text-muted" for="remember">Ingat sesi login saya</label>
                    </div>
                    <button type="submit" class="btn w-100 py-2 fw-bold text-white" style="background-color: #0F766E;">
                        Masuk ke Studio
                    </button>
                </form>

                <hr class="my-4">
                <div class="text-center small">
                    Belum punya akun?
                    <a href="/register" class="fw-semibold text-decoration-none" style="color: #0F766E;">Daftar &amp; Upload Foto Badan</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
