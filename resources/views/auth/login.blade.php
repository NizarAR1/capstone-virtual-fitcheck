@extends('layouts.app')

@section('title', 'Masuk — Virtual FitCheck')

@section('content')
<div class="row justify-content-center align-items-center g-4 my-2 my-lg-4">
    {{-- Kolom Kiri: Visual Hero Showcase (Desktop) --}}
    <div class="col-lg-6 d-none d-lg-block fc-animate">
        <div class="p-4 p-xl-5 rounded-4 border position-relative overflow-hidden"
             style="background: linear-gradient(135deg, rgba(79, 70, 229, 0.1) 0%, rgba(16, 185, 129, 0.08) 100%); border-color: var(--fc-border) !important;">
            <span class="badge rounded-pill px-3 py-2 mb-3" style="background: var(--fc-surface); color: var(--fc-accent); border: 1px solid var(--fc-border);">
                <i class="bi bi-stars me-1"></i>AI Virtual Try-On Studio
            </span>
            <h1 class="display-6 fw-extrabold mb-3" style="line-height: 1.15;">
                Coba Baju Marketplace di Tubuhmu Sebelum Checkout.
            </h1>
            <p class="fc-muted mb-4">
                Cukup unggah foto badan sekali, lalu padukan Atasan dan Bawahan incaranmu dari Shopee, Tokopedia, atau TikTok Shop dengan bantuan AI.
            </p>

            <div class="row g-3">
                <div class="col-6">
                    <div class="p-3 rounded-4 border" style="background: var(--fc-surface);">
                        <i class="bi bi-magic fs-4 d-block mb-2" style="color: var(--fc-accent);"></i>
                        <div class="fw-bold small mb-1">Render CatVTON AI</div>
                        <div class="fc-muted" style="font-size: 0.76rem;">Lipatan kain &amp; proporsi badan menyatu alami.</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 rounded-4 border" style="background: var(--fc-surface);">
                        <i class="bi bi-layout-split fs-4 d-block mb-2" style="color: var(--fc-emerald);"></i>
                        <div class="fw-bold small mb-1">Before–After Interaktif</div>
                        <div class="fc-muted" style="font-size: 0.76rem;">Bandingkan hasil outfit secara langsung di Lookbook.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Kartu Form Masuk --}}
    <div class="col-md-8 col-lg-5 fc-animate fc-delay-1">
        <div class="card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="fc-brand-icon mx-auto mb-3" style="width: 48px; height: 48px; font-size: 1.35rem; border-radius: 14px;">
                        <i class="bi bi-stars"></i>
                    </span>
                    <h4 class="fw-extrabold mb-1">Selamat Datang Kembali</h4>
                    <p class="small fc-muted mb-0">Masuk untuk membuka Studio Outfit AI dan riwayat Lookbook Anda.</p>
                </div>

                <form method="POST" action="/login">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="email">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="password">Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control border-end-0" placeholder="Masukkan password" required>
                            <button type="button" class="btn btn-fc-soft border-start-0 px-3" data-toggle-password="password" aria-label="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label small fc-muted" for="remember">Ingat sesi login saya</label>
                    </div>

                    <button type="submit" class="btn btn-fc-primary w-100 py-2 fw-bold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Masuk ke Studio
                    </button>
                </form>

                <hr class="my-4">
                <div class="text-center small fc-muted">
                    Belum punya akun?
                    <a href="/register" class="fw-bold text-decoration-none ms-1">Daftar &amp; Upload Foto Badan</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
