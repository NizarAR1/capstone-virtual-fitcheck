@extends('layouts.app')

@section('title', 'Daftar Akun & Foto Badan — Virtual FitCheck')

@section('content')
<style>
    .reg-cam-box {
        position: relative;
        background: #0d111a;
        border: 1px solid var(--fc-border);
        border-radius: 16px;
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

<div class="row justify-content-center my-2 fc-animate">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header p-4">
                <div class="d-inline-flex align-items-center gap-2 small fw-bold text-uppercase mb-1" style="color: var(--fc-accent); letter-spacing: 0.06em;">
                    <i class="bi bi-person-plus"></i> Buat Akun Baru
                </div>
                <h4 class="fw-extrabold mb-1">Daftar &amp; Siapkan Foto Badan Utama</h4>
                <p class="small fc-muted mb-0">Unggah 1 foto badan penuh (atau jepret kamera) sekali saat mendaftar agar langsung siap dipakai di Studio AI.</p>
            </div>

            <div class="card-body p-4">
                <form method="POST" action="/register" enctype="multipart/form-data" id="formRegister">
                    @csrf
                    <input type="hidden" name="foto_tubuh_base64" id="regFotoBase64">

                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="fc-step-badge">1</span>
                                <h6 class="fw-bold mb-0">Data Akun</h6>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="nama">Nama Lengkap</label>
                                <input type="text" name="nama" id="nama" class="form-control" value="{{ old('nama') }}" placeholder="Contoh: Gaza Al Aqsho" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="nama@email.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="regPassword">Password</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="regPassword" class="form-control border-end-0" placeholder="Minimal 6 karakter" required minlength="6">
                                    <button type="button" class="btn btn-fc-soft border-start-0 px-3" data-toggle-password="regPassword" aria-label="Tampilkan password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="regPasswordConfirm">Konfirmasi Password</label>
                                <div class="input-group">
                                    <input type="password" name="password_confirmation" id="regPasswordConfirm" class="form-control border-end-0" placeholder="Ulangi password" required minlength="6">
                                    <button type="button" class="btn btn-fc-soft border-start-0 px-3" data-toggle-password="regPasswordConfirm" aria-label="Tampilkan konfirmasi password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="p-3 rounded-4 border small fc-muted" style="background: var(--fc-surface-soft);">
                                <div class="fw-bold mb-1" style="color: var(--fc-ink);"><i class="bi bi-lightbulb me-1 text-warning"></i>Tips Foto Badan Terbaik</div>
                                <ul class="mb-0 ps-3">
                                    <li>Berdiri tegak menghadap depan dengan pencahayaan terang.</li>
                                    <li>Disarankan rasio potret (3:4) dengan tubuh terlihat jelas.</li>
                                    <li>Foto badan dapat diganti kapan saja di halaman <strong>Profil</strong>.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="fc-step-badge">2</span>
                                <h6 class="fw-bold mb-0">Foto Badan Utama (Manekin Pribadi)</h6>
                            </div>

                            <ul class="nav nav-pills nav-fill fc-segmented-tabs gap-1 mb-3" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active" type="button" data-bs-toggle="pill" data-bs-target="#regTabUpload">
                                        <i class="bi bi-upload me-1"></i>Upload Foto
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" type="button" data-bs-toggle="pill" data-bs-target="#regTabKamera">
                                        <i class="bi bi-camera-video me-1"></i>Jepret Kamera
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="regTabUpload">
                                    <div class="fc-dropzone mb-3">
                                        <input type="file" name="foto_tubuh_upload" id="regFotoUpload" accept="image/*">
                                        <i class="bi bi-cloud-arrow-up fs-2 d-block mb-1" style="color: var(--fc-accent);"></i>
                                        <div class="small fw-semibold">Seret foto badan ke sini atau klik untuk memilih</div>
                                        <div class="fc-muted" style="font-size: 0.74rem;">PNG, JPG, WEBP — disarankan rasio 3:4</div>
                                    </div>
                                    <div id="regPreviewWrap" class="text-center d-none">
                                        <div class="p-2 rounded-4 border d-inline-block" style="background: var(--fc-surface-soft);">
                                            <img id="regPreviewImg" alt="Pratinjau Foto Badan" class="img-fluid rounded-3" style="max-height: 290px;">
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="regTabKamera">
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <button type="button" id="btnRegCamStart" class="btn btn-sm btn-fc-primary px-3"><i class="bi bi-camera-video me-1"></i>Nyalakan</button>
                                        <button type="button" id="btnRegCamSnap" class="btn btn-sm btn-fc-soft px-3" disabled><i class="bi bi-camera-fill me-1"></i>Ambil Foto</button>
                                        <button type="button" id="btnRegCamStop" class="btn btn-sm btn-outline-danger" disabled>Matikan</button>
                                    </div>
                                    <div class="reg-cam-box mb-2">
                                        <video id="regVideo" autoplay playsinline muted></video>
                                    </div>
                                    <div id="regSnapBadge" class="alert alert-success border-0 py-2 px-3 small d-none mb-0 rounded-3">
                                        <i class="bi bi-check-circle-fill me-1"></i>Foto dari kamera siap disimpan!
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="small fc-muted">
                            Sudah punya akun? <a href="/login" class="fw-bold text-decoration-none">Masuk di sini</a>
                        </div>
                        <button type="submit" class="btn btn-fc-primary px-4 py-2 fw-bold">
                            <i class="bi bi-check2-circle me-1"></i>Daftar &amp; Masuk ke Studio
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
