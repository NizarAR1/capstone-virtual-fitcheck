@extends('layouts.app')

@section('title', 'Daftar Akun & Upload Foto Badan — Virtual FitCheck')

@section('content')
<style>
    .btn-teal { background-color: #0F766E; border-color: #0F766E; color: #fff; }
    .btn-teal:hover, .btn-teal:focus { background-color: #0d645d; border-color: #0d645d; color: #fff; }
    .reg-cam-box {
        position: relative;
        background: #111827;
        border-radius: 0.75rem;
        overflow: hidden;
        aspect-ratio: 3 / 4;
        max-height: 360px;
        margin: 0 auto;
    }
    .reg-cam-box video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scaleX(-1);
    }
</style>

<div class="row justify-content-center my-3">
    <div class="col-lg-10">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0" style="color: #0F766E;">Daftar Akun &amp; Siapkan Foto Badan Utama</h5>
                <div class="small text-muted">Cukup upload 1 foto badan penuh (atau jepret kamera) sekali saat mendaftar—otomatis digunakan di Studio untuk mencoba full outfit.</div>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/register" enctype="multipart/form-data" id="formRegister">
                    @csrf
                    <input type="hidden" name="foto_tubuh_base64" id="regFotoBase64">

                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold text-secondary mb-3">1. Data Akun</h6>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="nama">Nama Lengkap</label>
                                <input type="text" name="nama" id="nama" class="form-control" value="{{ old('nama') }}" placeholder="Contoh: Nizar Ahmad" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="nama@email.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="password">Password</label>
                                <input type="password" name="password" id="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="password_confirmation">Konfirmasi Password</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Ulangi password" required minlength="6">
                            </div>
                            <div class="alert alert-light border small text-muted mb-0">
                                <strong>Tips foto badan terbaik:</strong>
                                <ul class="mb-0 ps-3 mt-1">
                                    <li>Berdiri tegak menghadap depan dengan pencahayaan terang.</li>
                                    <li>Pastikan <strong>kepala hingga ujung sepatu</strong> terlihat penuh jika ingin mencoba full outfit (topi, baju, celana, sepatu).</li>
                                    <li>Foto badan bisa diganti kapan saja di halaman <strong>Profil</strong>.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="fw-bold text-secondary mb-3">2. Foto Badan Utama (Manekin Pribadi)</h6>

                            <ul class="nav nav-pills nav-fill gap-2 mb-3" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active btn-sm fw-semibold" type="button" data-bs-toggle="pill" data-bs-target="#regTabUpload">
                                        Upload Foto
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link btn-sm fw-semibold" type="button" data-bs-toggle="pill" data-bs-target="#regTabKamera">
                                        Jepret Kamera
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="regTabUpload">
                                    <div class="mb-3">
                                        <input type="file" name="foto_tubuh_upload" id="regFotoUpload" class="form-control form-control-sm" accept="image/*">
                                        <div class="form-text">Format PNG/JPG/WEBP, disarankan rasio potret (3:4) seluruh badan.</div>
                                    </div>
                                    <div id="regPreviewWrap" class="text-center d-none">
                                        <div class="border rounded bg-light p-2 d-inline-block">
                                            <img id="regPreviewImg" alt="Pratinjau Foto Badan" class="img-fluid rounded" style="max-height: 300px;">
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="regTabKamera">
                                    <div class="d-flex gap-2 mb-2">
                                        <button type="button" id="btnRegCamStart" class="btn btn-sm btn-teal">Nyalakan Kamera</button>
                                        <button type="button" id="btnRegCamSnap" class="btn btn-sm btn-success" disabled>Ambil Foto</button>
                                        <button type="button" id="btnRegCamStop" class="btn btn-sm btn-outline-danger" disabled>Matikan</button>
                                    </div>
                                    <div class="reg-cam-box mb-2">
                                        <video id="regVideo" autoplay playsinline muted></video>
                                    </div>
                                    <div id="regSnapBadge" class="alert alert-success py-1 px-2 small d-none mb-0">
                                        Foto dari kamera siap disimpan!
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="small">
                            Sudah punya akun? <a href="/login" class="fw-semibold text-decoration-none" style="color: #0F766E;">Login di sini</a>
                        </div>
                        <button type="submit" class="btn btn-teal px-4 py-2 fw-bold">
                            Daftar &amp; Masuk ke Studio
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<canvas id="regCanvas" class="d-none"></canvas>
@endsection

@section('scripts')
<script>
    const regFotoUpload = document.getElementById('regFotoUpload');
    const regFotoBase64 = document.getElementById('regFotoBase64');
    const regPreviewWrap = document.getElementById('regPreviewWrap');
    const regPreviewImg = document.getElementById('regPreviewImg');

    const regVideo = document.getElementById('regVideo');
    const btnStart = document.getElementById('btnRegCamStart');
    const btnSnap = document.getElementById('btnRegCamSnap');
    const btnStop = document.getElementById('btnRegCamStop');
    const regSnapBadge = document.getElementById('regSnapBadge');
    let regStream = null;

    regFotoUpload.addEventListener('change', () => {
        if (regFotoUpload.files && regFotoUpload.files[0]) {
            regFotoBase64.value = '';
            regSnapBadge.classList.add('d-none');
            regPreviewImg.src = URL.createObjectURL(regFotoUpload.files[0]);
            regPreviewWrap.classList.remove('d-none');
        }
    });

    btnStart.addEventListener('click', async () => {
        try {
            regStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            regVideo.srcObject = regStream;
            await regVideo.play();
            btnStart.disabled = true;
            btnSnap.disabled = false;
            btnStop.disabled = false;
        } catch (err) {
            alert('Kamera tidak bisa dibuka. Pastikan izin kamera aktif.');
        }
    });

    function stopRegCam() {
        if (regStream) {
            regStream.getTracks().forEach(t => t.stop());
            regVideo.srcObject = null;
            regStream = null;
        }
        btnStart.disabled = false;
        btnSnap.disabled = true;
        btnStop.disabled = true;
    }

    btnStop.addEventListener('click', stopRegCam);
    window.addEventListener('beforeunload', stopRegCam);

    btnSnap.addEventListener('click', () => {
        if (!regStream || regVideo.readyState < 2) return;
        const vw = regVideo.videoWidth || 720;
        const vh = regVideo.videoHeight || 960;
        const targetRatio = 3 / 4;
        let sx = 0, sy = 0, sw = vw, sh = vh;
        if (vw / vh > targetRatio) {
            sw = vh * targetRatio;
            sx = (vw - sw) / 2;
        } else {
            sh = vw / targetRatio;
            sy = (vh - sh) / 2;
        }
        const c = document.getElementById('regCanvas');
        c.width = 768;
        c.height = 1024;
        const ctx = c.getContext('2d');
        ctx.translate(c.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(regVideo, sx, sy, sw, sh, 0, 0, c.width, c.height);

        const dataUrl = c.toDataURL('image/jpeg', 0.92);
        regFotoBase64.value = dataUrl;
        regFotoUpload.value = '';
        regPreviewImg.src = dataUrl;
        regPreviewWrap.classList.remove('d-none');
        regSnapBadge.classList.remove('d-none');
    });
</script>
@endsection
