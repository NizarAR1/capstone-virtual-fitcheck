@extends('layouts.app')

@section('title', 'Studio Virtual Try-On — Virtual FitCheck')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Kamera Virtual Try-On</span>
                <div class="d-flex gap-2">
                    <button type="button" id="btnMulaiKamera" class="btn btn-sm btn-primary">Nyalakan Kamera</button>
                    <button type="button" id="btnMatikanKamera" class="btn btn-sm btn-outline-danger" disabled>Matikan</button>
                </div>
            </div>
            <div class="card-body text-center">
                <div id="areaKamera" class="position-relative bg-dark rounded overflow-hidden mx-auto" style="max-width: 520px; aspect-ratio: 4/3;">
                    <video id="videoKamera" autoplay playsinline class="w-100 h-100" style="object-fit: cover; transform: scaleX(-1);"></video>
                    <img id="overlayBaju" src="" alt="" class="position-absolute d-none" style="pointer-events: none; left: 50%; top: 55%; width: 50%; transform: translate(-50%, -50%);">
                    <div id="infoKamera" class="position-absolute top-50 start-50 translate-middle text-white-50">
                        Klik "Nyalakan Kamera" lalu pilih baju di sebelah kanan
                    </div>
                </div>

                <div class="row g-2 mt-3 text-start">
                    <div class="col-md-4">
                        <label class="form-label small mb-0">Ukuran Baju (<span id="valUkuran">50</span>%)</label>
                        <input type="range" id="sliderUkuran" class="form-range" min="20" max="95" value="50">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-0">Posisi Atas/Bawah (<span id="valY">58</span>%)</label>
                        <input type="range" id="sliderY" class="form-range" min="15" max="90" value="58">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-0">Posisi Kiri/Kanan (<span id="valX">50</span>%)</label>
                        <input type="range" id="sliderX" class="form-range" min="15" max="85" value="50">
                    </div>
                </div>

                <div class="form-check form-switch text-start mt-2">
                    <input class="form-check-input" type="checkbox" id="cekAutoBlend" checked>
                    <label class="form-check-label small" for="cekAutoBlend">
                        Mode Auto-Blend (otomatis samarkan latar putih foto baju dari marketplace)
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Pasang & Simpan Hasil Try-On</div>
            <div class="card-body">
                <form method="POST" action="/sesi-coba" id="formSesiCoba">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Pilih Pengguna</label>
                        <select name="pengguna_id" class="form-select" required>
                            @foreach ($penggunaList as $u)
                                <option value="{{ $u->id }}">{{ $u->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Pilih Baju dari Katalog</label>
                        <select name="pakaian_id" id="pilihBaju" class="form-select" required>
                            <option value="">-- Pilih Baju yang Sudah Diunggah --</option>
                            @foreach ($pakaianList as $baju)
                                <option value="{{ $baju->id }}"
                                    data-gambar="{{ str_contains($baju->gambar_baju, '/') ? asset('storage/' . $baju->gambar_baju) : '' }}">
                                    {{ $baju->nama_baju }} ({{ $baju->sumber_marketplace }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Belum ada baju berfoto? Unggah dulu di menu <a href="/pakaian">Katalog Baju</a>.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Kecocokan</label>
                        <textarea name="catatan_kecocokan" class="form-control" rows="2" placeholder="Contoh: Warnanya cocok, potongan bahu pas"></textarea>
                    </div>

                    <input type="hidden" name="foto_kamera_base64" id="inputFotoKamera">
                    <input type="hidden" name="hasil_ai_base64" id="inputHasilAi">

                    <button type="button" id="btnTangkap" class="btn btn-warning w-100 mb-2 fw-semibold">
                        1. Tangkap & Proses Pemakaian Baju
                    </button>

                    <div id="blokPreview" class="d-none text-center mb-3">
                        <div class="small text-muted mb-1">Pratinjau Hasil Try-On:</div>
                        <img id="previewHasil" class="img-fluid rounded border" style="max-height: 200px;">
                    </div>

                    <button type="submit" id="btnSimpan" class="btn btn-success w-100" disabled>
                        2. Simpan ke Riwayat Database
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Riwayat Sesi Coba Baju Terbaru</div>
    <div class="card-body">
        @if (count($sesiList) === 0)
            <p class="text-danger mb-0">Data tidak ditemukan.</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Pengguna</th>
                            <th>Baju Dicoba</th>
                            <th>Foto Kamera</th>
                            <th>Hasil Try-On</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sesiList as $sesi)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <a href="/pengguna/{{ $sesi->pengguna->id }}">{{ $sesi->pengguna->nama }}</a>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $sesi->pakaian->nama_baju }}</div>
                                    @foreach ($sesi->pakaian->kategori as $kat)
                                        <span class="badge bg-info text-dark">{{ $kat->nama_kategori }}</span>
                                    @endforeach
                                </td>
                                <td>
                                    @if (str_contains($sesi->foto_kamera, '/'))
                                        <img src="{{ asset('storage/' . $sesi->foto_kamera) }}" style="height: 75px; border-radius: 6px;">
                                    @else
                                        <span class="text-muted small">{{ $sesi->foto_kamera }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($sesi->hasil_ai && str_contains($sesi->hasil_ai, '/'))
                                        <img src="{{ asset('storage/' . $sesi->hasil_ai) }}" style="height: 75px; border-radius: 6px;">
                                    @else
                                        <span class="text-muted small">{{ $sesi->hasil_ai ?? '-' }}</span>
                                    @endif
                                </td>
                                <td>{{ $sesi->catatan_kecocokan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<canvas id="canvasKamera" class="d-none"></canvas>
<canvas id="canvasHasil" class="d-none"></canvas>
@endsection

@section('scripts')
<script>
    const video = document.getElementById('videoKamera');
    const overlay = document.getElementById('overlayBaju');
    const infoKamera = document.getElementById('infoKamera');
    const btnMulai = document.getElementById('btnMulaiKamera');
    const btnMatikan = document.getElementById('btnMatikanKamera');
    const pilihBaju = document.getElementById('pilihBaju');
    const sliderUkuran = document.getElementById('sliderUkuran');
    const sliderY = document.getElementById('sliderY');
    const sliderX = document.getElementById('sliderX');
    const cekAutoBlend = document.getElementById('cekAutoBlend');
    const btnTangkap = document.getElementById('btnTangkap');
    const btnSimpan = document.getElementById('btnSimpan');
    let streamAktif = null;

    function perbaruiOverlay() {
        const ukuran = sliderUkuran.value;
        const posY = sliderY.value;
        const posX = sliderX.value;

        document.getElementById('valUkuran').textContent = ukuran;
        document.getElementById('valY').textContent = posY;
        document.getElementById('valX').textContent = posX;

        overlay.style.width = ukuran + '%';
        overlay.style.top = posY + '%';
        overlay.style.left = posX + '%';
        overlay.style.mixBlendMode = cekAutoBlend.checked ? 'multiply' : 'normal';
    }

    pilihBaju.addEventListener('change', () => {
        const opt = pilihBaju.options[pilihBaju.selectedIndex];
        const urlGambar = opt.getAttribute('data-gambar');

        if (urlGambar) {
            overlay.src = urlGambar;
            overlay.classList.remove('d-none');
            perbaruiOverlay();
        } else {
            overlay.classList.add('d-none');
            overlay.src = '';
        }
    });

    [sliderUkuran, sliderY, sliderX, cekAutoBlend].forEach(el => {
        el.addEventListener('input', perbaruiOverlay);
    });

    btnMulai.addEventListener('click', async () => {
        try {
            streamAktif = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = streamAktif;
            infoKamera.classList.add('d-none');
            btnMulai.disabled = true;
            btnMatikan.disabled = false;
        } catch (err) {
            alert('Kamera gagal dibuka. Pastikan izin kamera di browser diizinkan.');
        }
    });

    btnMatikan.addEventListener('click', () => {
        if (streamAktif) {
            streamAktif.getTracks().forEach(track => track.stop());
            video.srcObject = null;
            streamAktif = null;
        }
        infoKamera.classList.remove('d-none');
        btnMulai.disabled = false;
        btnMatikan.disabled = true;
    });

    btnTangkap.addEventListener('click', () => {
        if (!streamAktif) {
            alert('Nyalakan kamera terlebih dahulu!');
            return;
        }
        if (!overlay.src || overlay.classList.contains('d-none')) {
            alert('Pilih baju yang memiliki gambar dari katalog terlebih dahulu!');
            return;
        }

        const w = video.videoWidth || 640;
        const h = video.videoHeight || 480;

        // 1. Simpan foto kamera asli (mirror seperti pratinjau)
        const cKamera = document.getElementById('canvasKamera');
        cKamera.width = w;
        cKamera.height = h;
        const ctxK = cKamera.getContext('2d');
        ctxK.translate(w, 0);
        ctxK.scale(-1, 1);
        ctxK.drawImage(video, 0, 0, w, h);
        const base64Kamera = cKamera.toDataURL('image/png');

        // 2. Gabungkan foto kamera + gambar baju (hasil try-on)
        const cHasil = document.getElementById('canvasHasil');
        cHasil.width = w;
        cHasil.height = h;
        const ctxH = cHasil.getContext('2d');
        ctxH.drawImage(cKamera, 0, 0, w, h);

        const bajuW = w * (parseFloat(sliderUkuran.value) / 100);
        const rasio = overlay.naturalHeight / (overlay.naturalWidth || 1);
        const bajuH = bajuW * rasio;
        const centerX = w * (parseFloat(sliderX.value) / 100);
        const centerY = h * (parseFloat(sliderY.value) / 100);

        ctxH.save();
        if (cekAutoBlend.checked) {
            ctxH.globalCompositeOperation = 'multiply';
        }
        ctxH.drawImage(overlay, centerX - (bajuW / 2), centerY - (bajuH / 2), bajuW, bajuH);
        ctxH.restore();

        const base64Hasil = cHasil.toDataURL('image/png');

        document.getElementById('inputFotoKamera').value = base64Kamera;
        document.getElementById('inputHasilAi').value = base64Hasil;
        document.getElementById('previewHasil').src = base64Hasil;
        document.getElementById('blokPreview').classList.remove('d-none');
        btnSimpan.disabled = false;
    });
</script>
@endsection