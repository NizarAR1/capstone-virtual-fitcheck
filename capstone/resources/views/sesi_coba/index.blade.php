@extends('layouts.app')

@section('title', 'Studio Virtual Try-On AI — Virtual FitCheck')

@section('content')
<style>
    .btn-teal {
        background-color: #0F766E;
        border-color: #0F766E;
        color: #fff;
    }
    .btn-teal:hover, .btn-teal:focus {
        background-color: #0d645d;
        border-color: #0d645d;
        color: #fff;
    }
    .nav-pills .nav-link.active {
        background-color: #0F766E;
    }
    .nav-pills .nav-link {
        color: #0F766E;
        border: 1px solid rgba(15, 118, 110, 0.25);
    }
    .kamera-stage {
        position: relative;
        background: #111827;
        border-radius: 0.75rem;
        overflow: hidden;
        width: 100%;
        max-width: 520px;
        aspect-ratio: 3 / 4;
        max-height: 460px;
        margin: 0 auto;
    }
    .kamera-stage video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scaleX(-1);
        display: block;
    }
    .panduan-overlay {
        position: absolute;
        inset: 0;
        pointer-events: none;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .countdown-overlay {
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 5rem;
        font-weight: 800;
        color: #fff;
        text-shadow: 0 4px 16px rgba(0, 0, 0, 0.6);
        z-index: 10;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color: #0F766E;">Studio Virtual Try-On AI (Hybrid)</h4>
        <div class="small text-muted">Jepret dari kamera live atau unggah foto tubuh — AI Generative CatVTON akan mengganti pakaian secara realistis.</div>
    </div>
    @if (!empty($vtonGradioUrl))
        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">
            Server AI Colab: {{ parse_url($vtonGradioUrl, PHP_URL_HOST) ?: $vtonGradioUrl }}
        </span>
    @else
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
            Server AI Belum Dikonfigurasi (VTON_GRADIO_URL kosong)
        </span>
    @endif
</div>

@if (empty($vtonGradioUrl))
    <div class="alert alert-warning small">
        <strong>Konfigurasi Server AI Colab diperlukan:</strong>
        Jalankan notebook <code>colab_vton_server.ipynb</code> di Google Colab (GPU T4), salin link publik <code>https://xxxx.gradio.live</code>, lalu isi <code>VTON_GRADIO_URL=https://xxxx.gradio.live</code> di file <code>.env</code> dan jalankan <code>php artisan config:clear</code>.
    </div>
@endif

@if ($penggunaList->isEmpty())
    <div class="alert alert-warning small">
        Belum ada data pengguna. Tambahkan minimal 1 pengguna di menu <a href="/pengguna" class="alert-link">Pengguna</a> terlebih dahulu.
    </div>
@endif

<form method="POST" action="/sesi-coba" enctype="multipart/form-data" id="formTryOn">
    @csrf
    <input type="hidden" name="mode_input" id="inputMode" value="{{ old('mode_input', 'kamera') }}">
    <input type="hidden" name="foto_kamera_base64" id="inputFotoKamera">

    <div class="row g-4 mb-4">
        {{-- LANGKAH 1: UPLOAD / PILIH GAMBAR BAJU --}}
        <div class="col-lg-5">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span>1. Upload Gambar Baju</span>
                    <span class="badge text-bg-light border fw-normal">Tanpa Hapus BG</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small mb-1" for="inputBajuUpload">Upload Foto Produk Baju</label>
                        <input type="file" name="gambar_baju_upload" id="inputBajuUpload" class="form-control form-control-sm" accept="image/*">
                        <div class="form-text">Langsung unggah foto baju dari marketplace (kaos, kemeja, jaket, celana, atau dress) tanpa perlu menghapus background.</div>
                    </div>

                    <div id="previewBajuWrap" class="text-center mb-3 d-none">
                        <div class="border rounded bg-light p-2 d-inline-block">
                            <img id="previewBajuImg" alt="Pratinjau Baju" class="img-fluid rounded" style="max-height: 210px; object-fit: contain;">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-muted mb-1" for="inputNamaBaju">Nama Baju Baru (Opsional)</label>
                        <input type="text" name="nama_baju_baru" id="inputNamaBaju" class="form-control form-control-sm"
                               placeholder="Contoh: Kemeja Flanel Kotak" value="{{ old('nama_baju_baru') }}">
                    </div>

                    <hr class="my-3">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1" for="pilihBajuKatalog">Atau Pilih dari Katalog Database</label>
                        <select name="pakaian_id" id="pilihBajuKatalog" class="form-select form-select-sm">
                            <option value="">-- Gunakan baju yang baru di-upload di atas --</option>
                            @foreach ($pakaianList as $baju)
                                <option value="{{ $baju->id }}"
                                    data-gambar="{{ str_contains($baju->gambar_baju, '/') ? asset('storage/' . $baju->gambar_baju) : '' }}"
                                    {{ (string) old('pakaian_id') === (string) $baju->id ? 'selected' : '' }}>
                                    {{ $baju->nama_baju }} ({{ $baju->sumber_marketplace }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="selectKategoriVton">Jenis Pakaian</label>
                            <select name="kategori_vton" id="selectKategoriVton" class="form-select form-select-sm" required>
                                <option value="upper_body" {{ old('kategori_vton', 'upper_body') === 'upper_body' ? 'selected' : '' }}>Atasan (Kaos/Kemeja/Jaket)</option>
                                <option value="lower_body" {{ old('kategori_vton') === 'lower_body' ? 'selected' : '' }}>Bawahan (Celana/Rok)</option>
                                <option value="dresses" {{ old('kategori_vton') === 'dresses' ? 'selected' : '' }}>Terusan (Dress/Gamis)</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="selectPengguna">Pengguna</label>
                            <select name="pengguna_id" id="selectPengguna" class="form-select form-select-sm" required>
                                @foreach ($penggunaList as $u)
                                    <option value="{{ $u->id }}" {{ (string) old('pengguna_id') === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="form-label small text-muted mb-1" for="inputCatatan">Catatan Kecocokan (Opsional)</label>
                        <input type="text" name="catatan_kecocokan" id="inputCatatan" class="form-control form-control-sm"
                               placeholder="Contoh: Coba kemeja biru untuk acara kampus" value="{{ old('catatan_kecocokan') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- LANGKAH 2: 2 MODE SUMBER TUBUH (KAMERA LIVE UNTUK JEPRET ATAU UPLOAD FOTO) --}}
        <div class="col-lg-7">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span>2. Ambil Foto Tubuh &amp; Render AI</span>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">CatVTON Generative AI</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <ul class="nav nav-pills nav-fill gap-2 mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ old('mode_input', 'kamera') === 'kamera' ? 'active' : '' }} fw-semibold btn-sm"
                                    id="tabBtnKamera" data-bs-toggle="pill" data-bs-target="#panelKamera" type="button" role="tab">
                                Pilihan 1: Mode Kamera Live
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ old('mode_input') === 'upload' ? 'active' : '' }} fw-semibold btn-sm"
                                    id="tabBtnUpload" data-bs-toggle="pill" data-bs-target="#panelUpload" type="button" role="tab">
                                Pilihan 2: Mode Upload Foto Tubuh
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content flex-grow-1">
                        {{-- PILIHAN 1: MODE KAMERA LIVE (CERMIN + PANDUAN POSISI + JEPRET) --}}
                        <div class="tab-pane fade {{ old('mode_input', 'kamera') === 'kamera' ? 'show active' : '' }}" id="panelKamera" role="tabpanel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex gap-2">
                                    <button type="button" id="btnMulaiKamera" class="btn btn-sm btn-teal fw-semibold">Nyalakan Kamera</button>
                                    <button type="button" id="btnMatikanKamera" class="btn btn-sm btn-outline-danger" disabled>Matikan</button>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="togglePanduan" checked>
                                    <label class="form-check-label small text-muted" for="togglePanduan">Garis Panduan Badan</label>
                                </div>
                            </div>

                            <div class="kamera-stage mb-3">
                                <video id="videoKamera" autoplay playsinline muted></video>

                                {{-- Garis panduan posisi setengah badan (murni visual panduan, bukan stiker baju) --}}
                                <div id="panduanBadan" class="panduan-overlay d-none">
                                    <svg viewBox="0 0 300 400" class="w-100 h-100" style="opacity: 0.55;" aria-hidden="true">
                                        {{-- Frame panduan tipis --}}
                                        <rect x="24" y="20" width="252" height="360" rx="16" fill="none" stroke="#ffffff" stroke-width="1.5" stroke-dasharray="8 6" />
                                        {{-- Siluet panduan kepala & bahu setengah badan --}}
                                        <ellipse cx="150" cy="95" rx="34" ry="42" fill="none" stroke="#34D399" stroke-width="2" stroke-dasharray="6 4" />
                                        <path d="M 62 360 L 66 210 Q 70 165 112 154 L 128 148 Q 150 156 172 148 L 188 154 Q 230 165 234 210 L 238 360"
                                              fill="none" stroke="#34D399" stroke-width="2" stroke-dasharray="6 4" />
                                    </svg>
                                    <div class="position-absolute bottom-0 start-50 translate-middle-x mb-2 px-3 py-1 rounded-pill bg-dark bg-opacity-75 text-white text-nowrap" style="font-size: 11px;">
                                        Posisikan kepala, bahu, hingga pinggang di dalam garis panduan
                                    </div>
                                </div>

                                <div id="countdownOverlay" class="countdown-overlay d-none">3</div>

                                <div id="infoKamera" class="position-absolute top-50 start-50 translate-middle text-white-50 text-center px-4 w-100">
                                    <div class="fw-semibold text-white mb-1">Cermin Kamera Live</div>
                                    <div class="small">Klik <strong>Nyalakan Kamera</strong>, posisikan badan setengah badan / penuh di dalam bingkai, lalu klik <strong>Jepret &amp; Render AI</strong>.</div>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" id="btnRenderKamera" class="btn btn-success flex-grow-1 py-2 fw-bold" {{ $penggunaList->isEmpty() ? 'disabled' : '' }}>
                                    Jepret &amp; Render AI
                                </button>
                                <button type="button" id="btnTimerKamera" class="btn btn-outline-success py-2 fw-semibold" title="Hitung mundur 3 detik sebelum menjepret" {{ $penggunaList->isEmpty() ? 'disabled' : '' }}>
                                    Timer 3s
                                </button>
                            </div>
                        </div>

                        {{-- PILIHAN 2: MODE UPLOAD FOTO TUBUH --}}
                        <div class="tab-pane fade {{ old('mode_input') === 'upload' ? 'show active' : '' }}" id="panelUpload" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small mb-1" for="inputTubuhUpload">Pilih Foto Tubuh Kamu</label>
                                <input type="file" name="foto_tubuh_upload" id="inputTubuhUpload" class="form-control form-control-sm" accept="image/*">
                                <div class="form-text">Gunakan foto menghadap depan dengan cahaya terang (setengah badan untuk atasan, seluruh badan untuk bawahan/dress).</div>
                            </div>

                            <div id="previewTubuhWrap" class="text-center mb-3 d-none">
                                <div class="border rounded bg-light p-2 d-inline-block">
                                    <img id="previewTubuhImg" alt="Pratinjau Foto Tubuh" class="img-fluid rounded" style="max-height: 320px; object-fit: contain;">
                                </div>
                            </div>

                            <button type="button" id="btnRenderUpload" class="btn btn-success w-100 py-2 fw-bold" {{ $penggunaList->isEmpty() ? 'disabled' : '' }}>
                                Render AI
                            </button>
                        </div>
                    </div>

                    <div id="loadingAiBox" class="d-none alert alert-info mt-3 mb-0 text-center py-2 small">
                        <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                        <strong>AI CatVTON sedang merender pakaian secara realistis ke tubuhmu...</strong>
                        <div class="text-muted mt-1" style="font-size: 0.78rem;">Estimasi 15–45 detik di GPU T4 Google Colab. Mohon jangan tutup halaman ini.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- HASIL RENDER AI TERBARU (TAMPIL BESAR) --}}
@if ($hasilTerbaru && $hasilTerbaru->hasil_ai && str_contains($hasilTerbaru->hasil_ai, '/'))
<div class="card shadow-sm border-success mb-4">
    <div class="card-header bg-success text-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Hasil Render AI Terbaru — {{ $hasilTerbaru->pakaian?->nama_baju ?? 'Pakaian' }}</span>
        <a href="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" download class="btn btn-sm btn-light fw-semibold">
            Unduh Hasil
        </a>
    </div>
    <div class="card-body">
        <div class="row g-3 text-center align-items-center">
            <div class="col-md-4">
                <div class="small text-muted mb-1">Foto Awal</div>
                @if ($hasilTerbaru->foto_kamera && str_contains($hasilTerbaru->foto_kamera, '/'))
                    <img src="{{ asset('storage/' . $hasilTerbaru->foto_kamera) }}" alt="Foto Awal" class="img-fluid rounded border" style="max-height: 320px;">
                @else
                    <span class="text-muted small">{{ $hasilTerbaru->foto_kamera ?? '-' }}</span>
                @endif
            </div>
            <div class="col-md-4">
                <div class="small text-muted mb-1">Gambar Baju</div>
                @if ($hasilTerbaru->pakaian?->gambar_baju && str_contains($hasilTerbaru->pakaian->gambar_baju, '/'))
                    <img src="{{ asset('storage/' . $hasilTerbaru->pakaian->gambar_baju) }}" alt="Gambar Baju" class="img-fluid rounded border bg-light p-1" style="max-height: 260px;">
                @else
                    <span class="text-muted small">-</span>
                @endif
            </div>
            <div class="col-md-4">
                <div class="small fw-bold text-success mb-1">Hasil Render AI</div>
                <a href="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" target="_blank">
                    <img src="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" alt="Hasil Render AI" class="img-fluid rounded border border-success border-2" style="max-height: 360px;">
                </a>
            </div>
        </div>
    </div>
</div>
@endif

{{-- RIWAYAT SESI --}}
<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
        <span>Riwayat Virtual Try-On</span>
        <span class="badge text-bg-light border fw-normal">{{ count($sesiList) }} Sesi</span>
    </div>
    <div class="card-body">
        @if (count($sesiList) === 0)
            <p class="text-muted mb-0">Belum ada riwayat percobaan baju.</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Pengguna</th>
                            <th>Baju</th>
                            <th>Foto Awal</th>
                            <th>Hasil Render AI</th>
                            <th style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sesiList as $sesi)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    @if ($sesi->pengguna)
                                        <a href="/pengguna/{{ $sesi->pengguna->id }}">{{ $sesi->pengguna->nama }}</a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $sesi->pakaian?->nama_baju ?? '-' }}</div>
                                    @if ($sesi->catatan_kecocokan)
                                        <div class="small text-muted">{{ $sesi->catatan_kecocokan }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($sesi->foto_kamera && str_contains($sesi->foto_kamera, '/'))
                                        <img src="{{ asset('storage/' . $sesi->foto_kamera) }}" alt="Foto Awal" style="height: 85px; border-radius: 6px;">
                                    @else
                                        <span class="text-muted small">{{ $sesi->foto_kamera ?? '-' }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($sesi->hasil_ai && str_contains($sesi->hasil_ai, '/'))
                                        <a href="{{ asset('storage/' . $sesi->hasil_ai) }}" target="_blank">
                                            <img src="{{ asset('storage/' . $sesi->hasil_ai) }}" alt="Hasil Render AI" style="height: 85px; border-radius: 6px;">
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($sesi->hasil_ai && str_contains($sesi->hasil_ai, '/'))
                                        <a href="{{ asset('storage/' . $sesi->hasil_ai) }}" download class="btn btn-sm btn-outline-success w-100">
                                            Unduh
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<canvas id="canvasTangkap" class="d-none"></canvas>
@endsection

@section('scripts')
<script>
    const formTryOn = document.getElementById('formTryOn');
    const inputMode = document.getElementById('inputMode');
    const inputFotoKamera = document.getElementById('inputFotoKamera');
    const selectPengguna = document.getElementById('selectPengguna');

    const inputBajuUpload = document.getElementById('inputBajuUpload');
    const pilihBajuKatalog = document.getElementById('pilihBajuKatalog');
    const previewBajuWrap = document.getElementById('previewBajuWrap');
    const previewBajuImg = document.getElementById('previewBajuImg');

    const inputTubuhUpload = document.getElementById('inputTubuhUpload');
    const previewTubuhWrap = document.getElementById('previewTubuhWrap');
    const previewTubuhImg = document.getElementById('previewTubuhImg');

    const tabBtnKamera = document.getElementById('tabBtnKamera');
    const tabBtnUpload = document.getElementById('tabBtnUpload');
    const video = document.getElementById('videoKamera');
    const infoKamera = document.getElementById('infoKamera');
    const panduanBadan = document.getElementById('panduanBadan');
    const togglePanduan = document.getElementById('togglePanduan');
    const countdownOverlay = document.getElementById('countdownOverlay');

    const btnMulai = document.getElementById('btnMulaiKamera');
    const btnMatikan = document.getElementById('btnMatikanKamera');
    const btnRenderKamera = document.getElementById('btnRenderKamera');
    const btnTimerKamera = document.getElementById('btnTimerKamera');
    const btnRenderUpload = document.getElementById('btnRenderUpload');
    const loadingAiBox = document.getElementById('loadingAiBox');

    let streamAktif = null;
    let sedangCountdown = false;

    // Preview baju yang di-upload
    inputBajuUpload.addEventListener('change', () => {
        if (inputBajuUpload.files && inputBajuUpload.files[0]) {
            pilihBajuKatalog.value = '';
            previewBajuImg.src = URL.createObjectURL(inputBajuUpload.files[0]);
            previewBajuWrap.classList.remove('d-none');
        }
    });

    // Preview baju dari katalog
    pilihBajuKatalog.addEventListener('change', () => {
        const opt = pilihBajuKatalog.options[pilihBajuKatalog.selectedIndex];
        const url = opt ? opt.getAttribute('data-gambar') : '';
        if (url) {
            inputBajuUpload.value = '';
            previewBajuImg.src = url;
            previewBajuWrap.classList.remove('d-none');
        } else {
            if (pilihBajuKatalog.value !== '') {
                alert('Item katalog ini belum memiliki file gambar di storage. Silakan pilih baju lain atau unggah foto baju baru.');
                pilihBajuKatalog.value = '';
            }
            if (!inputBajuUpload.files || inputBajuUpload.files.length === 0) {
                previewBajuWrap.classList.add('d-none');
            }
        }
    });

    // Preview foto tubuh yang di-upload
    inputTubuhUpload.addEventListener('change', () => {
        if (inputTubuhUpload.files && inputTubuhUpload.files[0]) {
            previewTubuhImg.src = URL.createObjectURL(inputTubuhUpload.files[0]);
            previewTubuhWrap.classList.remove('d-none');
        }
    });

    // Sinkronkan mode input saat pindah tab
    tabBtnKamera.addEventListener('shown.bs.tab', () => { inputMode.value = 'kamera'; });
    tabBtnUpload.addEventListener('shown.bs.tab', () => { inputMode.value = 'upload'; });

    // Toggle garis panduan posisi badan (murni visual)
    togglePanduan.addEventListener('change', () => {
        if (streamAktif) {
            panduanBadan.classList.toggle('d-none', !togglePanduan.checked);
        }
    });

    // Nyalakan Kamera Live
    btnMulai.addEventListener('click', async () => {
        try {
            streamAktif = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'user',
                    width: { ideal: 960 },
                    height: { ideal: 1280 },
                },
                audio: false,
            });
            video.srcObject = streamAktif;
            await video.play();

            infoKamera.classList.add('d-none');
            panduanBadan.classList.toggle('d-none', !togglePanduan.checked);
            btnMulai.disabled = true;
            btnMatikan.disabled = false;
        } catch (err) {
            alert('Kamera tidak bisa dibuka. Pastikan izin kamera di browser aktif dan tidak sedang dipakai aplikasi lain.');
        }
    });

    function matikanKamera() {
        if (streamAktif) {
            streamAktif.getTracks().forEach(t => t.stop());
            video.srcObject = null;
            streamAktif = null;
        }
        infoKamera.classList.remove('d-none');
        panduanBadan.classList.add('d-none');
        countdownOverlay.classList.add('d-none');
        btnMulai.disabled = false;
        btnMatikan.disabled = true;
    }

    btnMatikan.addEventListener('click', matikanKamera);
    window.addEventListener('beforeunload', matikanKamera);

    function validasiSebelumKamera() {
        if (!selectPengguna.value) {
            alert('Pilih pengguna terlebih dahulu.');
            return false;
        }
        const bajuAda = (inputBajuUpload.files && inputBajuUpload.files.length > 0) || pilihBajuKatalog.value !== '';
        if (!bajuAda) {
            alert('Upload gambar baju (atau pilih dari katalog) di sebelah kiri terlebih dahulu.');
            return false;
        }
        if (!streamAktif || video.readyState < 2) {
            alert('Klik tombol "Nyalakan Kamera" terlebih dahulu.');
            return false;
        }
        return true;
    }

    function mulaiLoading() {
        btnRenderKamera.disabled = true;
        btnTimerKamera.disabled = true;
        btnRenderUpload.disabled = true;
        loadingAiBox.classList.remove('d-none');
    }

    function jepretDanKirimKamera() {
        const vw = video.videoWidth || 720;
        const vh = video.videoHeight || 960;

        // Crop tepat rasio 3:4 sesuai tampilan cermin .kamera-stage (cocok 1:1 dengan CatVTON 768x1024)
        const targetRatio = 3 / 4;
        let sx = 0, sy = 0, sw = vw, sh = vh;
        if (vw / vh > targetRatio) {
            sw = vh * targetRatio;
            sx = (vw - sw) / 2;
        } else {
            sh = vw / targetRatio;
            sy = (vh - sh) / 2;
        }

        const c = document.getElementById('canvasTangkap');
        c.width = 768;
        c.height = 1024;

        const ctx = c.getContext('2d');
        ctx.save();
        ctx.translate(c.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, sx, sy, sw, sh, 0, 0, c.width, c.height);
        ctx.restore();

        inputFotoKamera.value = c.toDataURL('image/jpeg', 0.92);
        inputMode.value = 'kamera';
        mulaiLoading();
        formTryOn.submit();
    }

    // Pilihan 1: Jepret Langsung & Render AI
    btnRenderKamera.addEventListener('click', () => {
        if (sedangCountdown || !validasiSebelumKamera()) return;
        jepretDanKirimKamera();
    });

    // Pilihan 1 (Opsional): Jepret dengan Timer 3 Detik agar sempat mundur
    btnTimerKamera.addEventListener('click', () => {
        if (sedangCountdown || !validasiSebelumKamera()) return;

        sedangCountdown = true;
        btnRenderKamera.disabled = true;
        btnTimerKamera.disabled = true;

        let detik = 3;
        countdownOverlay.textContent = String(detik);
        countdownOverlay.classList.remove('d-none');

        const interval = setInterval(() => {
            detik--;
            if (detik > 0) {
                countdownOverlay.textContent = String(detik);
            } else {
                clearInterval(interval);
                countdownOverlay.classList.add('d-none');
                sedangCountdown = false;

                if (streamAktif && video.readyState >= 2) {
                    jepretDanKirimKamera();
                } else {
                    btnRenderKamera.disabled = false;
                    btnTimerKamera.disabled = false;
                }
            }
        }, 1000);
    });

    // Pilihan 2: Upload Foto Tubuh & Render AI
    btnRenderUpload.addEventListener('click', () => {
        if (!selectPengguna.value) {
            alert('Pilih pengguna terlebih dahulu.');
            return;
        }
        const bajuAda = (inputBajuUpload.files && inputBajuUpload.files.length > 0) || pilihBajuKatalog.value !== '';
        if (!bajuAda) {
            alert('Upload gambar baju (atau pilih dari katalog) di sebelah kiri terlebih dahulu.');
            return;
        }
        if (!inputTubuhUpload.files || inputTubuhUpload.files.length === 0) {
            alert('Pilih file foto tubuh terlebih dahulu.');
            return;
        }

        inputFotoKamera.value = '';
        inputMode.value = 'upload';
        mulaiLoading();
        formTryOn.submit();
    });

    // Tampilkan preview otomatis jika sebelumnya sudah memilih baju katalog (old input)
    if (pilihBajuKatalog.value) {
        pilihBajuKatalog.dispatchEvent(new Event('change'));
    }
</script>
@endsection
