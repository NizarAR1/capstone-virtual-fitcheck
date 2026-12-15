@extends('layouts.app')

@section('title', 'Profil & Foto Badan Utama — Virtual FitCheck')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-bold">Foto Badan Aktif Saat Ini</div>
            <div class="card-body text-center d-flex flex-column justify-content-center align-items-center">
                @if ($pengguna->foto_tubuh && str_contains($pengguna->foto_tubuh, '/'))
                    <img id="fotoProfilAktif" src="{{ asset('storage/' . $pengguna->foto_tubuh) }}" alt="Foto Badan {{ $pengguna->nama }}"
                         class="img-fluid rounded border shadow-sm mb-3" style="max-height: 420px; object-fit: contain;">
                    <div class="small text-muted">Foto ini otomatis dipakai di Studio Outfit AI setiap kali Anda mencoba baju, celana, sepatu, topi, dan aksesoris.</div>
                @else
                    <div class="alert alert-warning w-100 mb-0">
                        Belum ada foto badan utama. Silakan unggah foto badan penuh di form sebelah kanan.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Edit Profil &amp; Ganti Foto Badan</span>
                <a href="/sesi-coba" class="btn btn-sm btn-outline-secondary">Kembali ke Studio</a>
            </div>
            <div class="card-body">
                <form method="POST" action="/profil" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="foto_tubuh_base64" id="profilFotoBase64">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="nama">Nama Lengkap</label>
                            <input type="text" name="nama" id="nama" class="form-control form-control-sm" value="{{ old('nama', $pengguna->nama) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="email">Email</label>
                            <input type="email" name="email" id="email" class="form-control form-control-sm" value="{{ old('email', $pengguna->email) }}" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-muted" for="password">Password Baru (Opsional)</label>
                            <input type="password" name="password" id="password" class="form-control form-control-sm" placeholder="Kosongkan jika tidak diubah">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-muted" for="password_confirmation">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control form-control-sm" placeholder="Ulangi password baru">
                        </div>
                    </div>

                    <hr>
                    <h6 class="fw-bold small mb-2">Ganti Foto Badan Utama (Opsional)</h6>
                    <div class="mb-3">
                        <input type="file" name="foto_tubuh_upload" id="profilFotoUpload" class="form-control form-control-sm" accept="image/*">
                        <div class="form-text">Upload foto penuh (kepala hingga kaki) menghadap depan agar semua slot outfit bekerja maksimal.</div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex gap-2 mb-2">
                            <button type="button" id="btnProfCamStart" class="btn btn-sm btn-outline-primary">Atau Jepret dari Kamera</button>
                            <button type="button" id="btnProfCamSnap" class="btn btn-sm btn-success d-none">Ambil Jepretan</button>
                            <button type="button" id="btnProfCamStop" class="btn btn-sm btn-outline-danger d-none">Matikan</button>
                        </div>
                        <div id="profCamWrap" class="d-none bg-dark rounded overflow-hidden mx-auto mb-2" style="max-width: 300px; aspect-ratio: 3/4;">
                            <video id="profVideo" autoplay playsinline muted class="w-100 h-100" style="object-fit: cover; transform: scaleX(-1);"></video>
                        </div>
                        <div id="profSnapInfo" class="alert alert-success py-1 px-2 small d-none mb-0">
                            Jepretan baru siap disimpan! Klik <strong>Simpan Perubahan</strong> di bawah.
                        </div>
                    </div>

                    <button type="submit" class="btn w-100 py-2 fw-bold text-white" style="background-color: #0F766E;">
                        Simpan Perubahan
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
    const btnStart = document.getElementById('btnProfCamStart');
    const btnSnap = document.getElementById('btnProfCamSnap');
    const btnStop = document.getElementById('btnProfCamStop');
    const camWrap = document.getElementById('profCamWrap');
    const videoEl = document.getElementById('profVideo');
    const snapInfo = document.getElementById('profSnapInfo');
    let stream = null;

    uploadEl.addEventListener('change', () => {
        if (uploadEl.files && uploadEl.files[0]) {
            base64El.value = '';
            snapInfo.classList.add('d-none');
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

        base64El.value = c.toDataURL('image/jpeg', 0.92);
        uploadEl.value = '';
        snapInfo.classList.remove('d-none');
        stopProfCam();
    });
</script>
@endsection
