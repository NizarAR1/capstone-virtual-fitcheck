@extends('layouts.app')

@section('title', 'Profil & Foto Badan Utama — Virtual FitCheck')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 fc-animate">
    <div>
        <div class="d-inline-flex align-items-center gap-2 small fw-bold text-uppercase mb-1" style="color: var(--fc-accent); letter-spacing: 0.06em;">
            <i class="bi bi-person-bounding-box"></i> Personal Mannequin
        </div>
        <h1 class="h3 fw-extrabold mb-1">Profil &amp; Foto Badan</h1>
        <p class="fc-muted small mb-0">Kelola informasi akun dan foto badan default untuk digunakan di Studio AI.</p>
    </div>
    <a href="/sesi-coba" class="btn btn-sm btn-fc-soft px-3 py-2">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Studio
    </a>
</div>

<div class="row g-4 align-items-start">
    {{-- Spotlight Foto Badan --}}
    <div class="col-lg-5 fc-animate fc-delay-1">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-bold">Foto Badan Aktif</span>
                <span class="badge rounded-pill" style="background: var(--fc-emerald-soft); color: var(--fc-emerald);">Default Studio</span>
            </div>
            <div class="card-body text-center p-4">
                @if ($pengguna->foto_tubuh && str_contains($pengguna->foto_tubuh, '/'))
                    <div class="p-2 rounded-4 border mb-3" style="background: var(--fc-surface-soft);">
                        <img id="fotoProfilAktif" src="{{ asset('storage/' . $pengguna->foto_tubuh) }}"
                             alt="Foto Badan {{ $pengguna->nama }}"
                             class="img-fluid rounded-3"
                             style="max-height: 410px; object-fit: contain; cursor: zoom-in;"
                             data-zoom-img="{{ asset('storage/' . $pengguna->foto_tubuh) }}"
                             data-zoom-title="Foto Badan — {{ $pengguna->nama }}">
                    </div>
                    <div class="small fc-muted">Foto ini otomatis dipakai setiap kali Anda mencoba Atasan dan Bawahan di Studio AI.</div>
                @else
                    <div class="p-4 rounded-4 border border-dashed mb-3" id="fotoProfilEmpty">
                        <i class="bi bi-person-bounding-box fs-1 fc-muted d-block mb-2"></i>
                        <div class="fw-bold mb-1">Belum Ada Foto Badan</div>
                        <div class="small fc-muted">Unggah foto badan penuh atau jepret lewat kamera di formulir sebelah kanan.</div>
                    </div>
                    <img id="fotoProfilAktif" src="" alt="Preview" class="img-fluid rounded-3 border d-none mb-3" style="max-height: 410px; object-fit: contain;">
                @endif
            </div>
        </div>
    </div>

    {{-- Form Edit Profil & Ganti Foto --}}
    <div class="col-lg-7 fc-animate fc-delay-2">
        <div class="card">
            <div class="card-header fw-bold">Edit Informasi &amp; Ganti Foto Badan</div>
            <div class="card-body p-4">
                <form method="POST" action="/profil" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="foto_tubuh_base64" id="profilFotoBase64">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="nama">Nama Lengkap</label>
                            <input type="text" name="nama" id="nama" class="form-control" value="{{ old('nama', $pengguna->nama) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="email">Email</label>
                            <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $pengguna->email) }}" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fc-muted" for="profPassword">Password Baru (Opsional)</label>
                            <div class="input-group">
                                <input type="password" name="password" id="profPassword" class="form-control border-end-0" placeholder="Kosongkan jika tetap">
                                <button type="button" class="btn btn-fc-soft border-start-0 px-3" data-toggle-password="profPassword" aria-label="Tampilkan password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fc-muted" for="profPasswordConfirm">Konfirmasi Password Baru</label>
                            <div class="input-group">
                                <input type="password" name="password_confirmation" id="profPasswordConfirm" class="form-control border-end-0" placeholder="Ulangi password baru">
                                <button type="button" class="btn btn-fc-soft border-start-0 px-3" data-toggle-password="profPasswordConfirm" aria-label="Tampilkan konfirmasi">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold small mb-2">Ganti Foto Badan Utama (Opsional)</h6>
                    <div class="fc-dropzone mb-3">
                        <input type="file" name="foto_tubuh_upload" id="profilFotoUpload" accept="image/*">
                        <i class="bi bi-cloud-arrow-up fs-2 d-block mb-1" style="color: var(--fc-accent);"></i>
                        <div class="small fw-semibold" id="profDropText">Seret foto badan baru ke sini atau klik untuk memilih</div>
                        <div class="fc-muted" style="font-size: 0.74rem;">Pratinjau langsung muncul pada kartu Foto Badan di sebelah kiri</div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <button type="button" id="btnProfCamStart" class="btn btn-sm btn-fc-soft px-3">
                                <i class="bi bi-camera-video me-1"></i>Atau Jepret dari Kamera
                            </button>
                            <button type="button" id="btnProfCamSnap" class="btn btn-sm btn-fc-primary d-none px-3">
                                <i class="bi bi-camera-fill me-1"></i>Ambil Jepretan
                            </button>
                            <button type="button" id="btnProfCamStop" class="btn btn-sm btn-outline-danger d-none">Matikan</button>
                        </div>
                        <div id="profCamWrap" class="d-none rounded-4 overflow-hidden mx-auto mb-2 border" style="max-width: 300px; aspect-ratio: 3/4; background: #0d111a;">
                            <video id="profVideo" autoplay playsinline muted class="w-100 h-100" style="object-fit: cover; transform: scaleX(-1);"></video>
                        </div>
                        <div id="profSnapInfo" class="alert alert-success border-0 py-2 px-3 small d-none mb-0 rounded-3">
                            <i class="bi bi-check-circle-fill me-1"></i>Jepretan baru siap disimpan! Klik <strong>Simpan Perubahan</strong> di bawah.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-fc-primary w-100 py-2 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<canvas id="profCanvas" class="d-none"></canvas>
@endsection

@section('scripts')
<script>
    const uploadEl = document.getElementById('profilFotoUpload');
    const base64El = document.getElementById('profilFotoBase64');
    const fotoProfilAktif = document.getElementById('fotoProfilAktif');
    const fotoProfilEmpty = document.getElementById('fotoProfilEmpty');
    const profDropText = document.getElementById('profDropText');
    const btnStart = document.getElementById('btnProfCamStart');
    const btnSnap = document.getElementById('btnProfCamSnap');
    const btnStop = document.getElementById('btnProfCamStop');
    const camWrap = document.getElementById('profCamWrap');
    const videoEl = document.getElementById('profVideo');
    const snapInfo = document.getElementById('profSnapInfo');
    let stream = null;

    function updateMannequinPreview(src) {
        if (fotoProfilAktif) {
            fotoProfilAktif.src = src;
            fotoProfilAktif.classList.remove('d-none');
        }
        if (fotoProfilEmpty) fotoProfilEmpty.classList.add('d-none');
    }

    uploadEl.addEventListener('change', () => {
        if (uploadEl.files && uploadEl.files[0]) {
            base64El.value = '';
            snapInfo.classList.add('d-none');
            updateMannequinPreview(URL.createObjectURL(uploadEl.files[0]));
            if (profDropText) profDropText.textContent = uploadEl.files[0].name;
        }
    });

    btnStart.addEventListener('click', async () => {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            videoEl.srcObject = stream;
            await videoEl.play();
            camWrap.classList.remove('d-none');
            btnSnap.classList.remove('d-none');
            btnStop.classList.remove('d-none');
        } catch (err) {
            alert('Kamera gagal dibuka. Pastikan izin kamera aktif.');
        }
    });

    function stopProfCam() {
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            videoEl.srcObject = null;
            stream = null;
        }
        camWrap.classList.add('d-none');
        btnSnap.classList.add('d-none');
        btnStop.classList.add('d-none');
    }

    btnStop.addEventListener('click', stopProfCam);
    window.addEventListener('beforeunload', stopProfCam);

    btnSnap.addEventListener('click', () => {
        if (!stream || videoEl.readyState < 2) return;
        const vw = videoEl.videoWidth || 720;
        const vh = videoEl.videoHeight || 960;
        const targetRatio = 3 / 4;
        let sx = 0, sy = 0, sw = vw, sh = vh;
        if (vw / vh > targetRatio) {
            sw = vh * targetRatio;
            sx = (vw - sw) / 2;
        } else {
            sh = vw / targetRatio;
            sy = (vh - sh) / 2;
        }
        const c = document.getElementById('profCanvas');
        c.width = 768;
        c.height = 1024;
        const ctx = c.getContext('2d');
        ctx.translate(c.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(videoEl, sx, sy, sw, sh, 0, 0, c.width, c.height);

        const dataUrl = c.toDataURL('image/jpeg', 0.92);
        base64El.value = dataUrl;
        uploadEl.value = '';
        updateMannequinPreview(dataUrl);
        snapInfo.classList.remove('d-none');
        stopProfCam();
    });
</script>
@endsection
