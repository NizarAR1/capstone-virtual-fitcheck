@extends('layouts.app')

@section('title', 'Studio Kamera & AI Virtual Try-On — Virtual FitCheck')

@push('styles')
<style>
    .studio-viewport {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: #0f172a;
        border-radius: 0.75rem;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .studio-media {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .studio-mirror {
        transform: scaleX(-1);
    }
    .garment-overlay {
        position: absolute;
        pointer-events: none;
        user-select: none;
        max-width: 90%;
        max-height: 90%;
        transition: opacity 0.15s ease;
    }
    .garment-multiply {
        mix-blend-mode: multiply;
    }
    .studio-placeholder {
        color: #94a3b8;
        text-align: center;
        padding: 2rem;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-stars text-primary me-2"></i>Studio Kamera &amp; AI Virtual Try-On</h1>
        <p class="text-muted mb-0">
            Nyalakan kamera, sesuaikan posisi pakaian marketplace secara real-time, lalu render hasil try-on.
        </p>
    </div>
    <div>
        @if (config('services.replicate.token'))
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                <i class="bi bi-cpu me-1"></i> Replicate IDM-VTON Aktif
            </span>
        @else
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                <i class="bi bi-layers me-1"></i> Mode Fallback Canvas 2D Lokal
            </span>
        @endif
    </div>
</div>

<!-- Studio Try-On Utama (FR-09, FR-10, FR-11) -->
<div class="row g-4 mb-5">
    <!-- Kolom Kamera & Pratinjau Overlay -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-camera-video me-2 text-primary"></i>Layar Studio Kamera</h5>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" id="btnStartCamera" class="btn btn-sm btn-primary">
                        <i class="bi bi-camera-video-fill me-1"></i> Nyalakan Kamera
                    </button>
                    <button type="button" id="btnStopCamera" class="btn btn-sm btn-outline-danger" disabled>
                        <i class="bi bi-stop-circle me-1"></i> Matikan
                    </button>
                    <div class="form-check form-switch d-flex align-items-center ms-2 mb-0">
                        <input class="form-check-input me-1" type="checkbox" id="toggleMirror" checked>
                        <label class="form-check-label small fw-semibold" for="toggleMirror">Mirror</label>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="studio-viewport mb-3" id="studioViewport">
                    <video id="cameraVideo" class="studio-media studio-mirror d-none" autoplay playsinline muted></video>
                    <img id="uploadedBodyPreview" class="studio-media d-none" alt="Pratinjau Foto Tubuh">
                    <div id="cameraPlaceholder" class="studio-placeholder">
                        <i class="bi bi-camera fs-1 d-block mb-2"></i>
                        <div class="fw-semibold">Kamera Belum Aktif</div>
                        <small>Klik <strong>Nyalakan Kamera</strong> atau unggah foto tubuh di bawah jika tidak memiliki webcam.</small>
                    </div>
                    <img id="garmentOverlay" class="garment-overlay d-none" alt="Overlay Pakaian">
                </div>

                <!-- Alternatif jika perangkat tidak ada webcam -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light rounded p-2 border">
                    <div class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i> Tidak ada kamera? Unggah foto tubuh sementara:
                    </div>
                    <input type="file" id="fallbackPhotoInput" class="form-control form-control-sm" style="max-width: 260px;" accept="image/png,image/jpeg,image/webp">
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kontrol Penyesuaian & Simpan Sesi -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-sliders me-2 text-primary"></i>Pengaturan &amp; Simpan Try-On</h5>
            </div>
            <div class="card-body">
                <form id="tryOnForm" action="{{ route('sesi-coba.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="foto_kamera_base64" id="fotoKameraBase64">
                    <input type="hidden" name="hasil_canvas_base64" id="hasilCanvasBase64">

                    <div class="mb-3">
                        <label for="pengguna_id" class="form-label fw-semibold">Pengguna <span class="text-danger">*</span></label>
                        <select id="pengguna_id" name="pengguna_id" class="form-select" required>
                            <option value="">-- Pilih Pengguna --</option>
                            @foreach ($penggunaList as $pengguna)
                                <option value="{{ $pengguna->id }}" {{ old('pengguna_id') == $pengguna->id ? 'selected' : '' }}>
                                    {{ $pengguna->nama }} ({{ $pengguna->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="pakaian_id" class="form-label fw-semibold">Pilih Pakaian Marketplace <span class="text-danger">*</span></label>
                        <select id="pakaian_id" name="pakaian_id" class="form-select" required>
                            <option value="">-- Pilih Pakaian --</option>
                            @foreach ($pakaianList as $baju)
                                <option value="{{ $baju->id }}"
                                        data-img="{{ asset('storage/' . $baju->gambar_baju) }}"
                                        {{ (string) old('pakaian_id', $selectedPakaianId) === (string) $baju->id ? 'selected' : '' }}>
                                    {{ $baju->nama_baju }} — {{ $baju->sumber_marketplace }} (Rp {{ number_format($baju->harga, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Kontrol Overlay Canvas / Pratinjau (FR-10) -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small"><i class="bi bi-aspect-ratio me-1"></i> Penyesuaian Pratinjau Baju</span>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="toggleAutoBlend" checked>
                                <label class="form-check-label small fw-semibold" for="toggleAutoBlend">Auto-Blend (Multiply)</label>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="rangeScale" class="form-label small mb-0 d-flex justify-content-between">
                                <span>Ukuran Baju</span>
                                <span id="valScale">55%</span>
                            </label>
                            <input type="range" class="form-range" id="rangeScale" min="20" max="110" value="55">
                        </div>

                        <div class="mb-2">
                            <label for="rangeX" class="form-label small mb-0 d-flex justify-content-between">
                                <span>Posisi Horizontal</span>
                                <span id="valX">50%</span>
                            </label>
                            <input type="range" class="form-range" id="rangeX" min="10" max="90" value="50">
                        </div>

                        <div>
                            <label for="rangeY" class="form-label small mb-0 d-flex justify-content-between">
                                <span>Posisi Vertikal</span>
                                <span id="valY">52%</span>
                            </label>
                            <input type="range" class="form-range" id="rangeY" min="10" max="90" value="52">
                        </div>
                    </div>

                    <div class="d-grid gap-2 mb-3">
                        <button type="button" id="btnCapture" class="btn btn-outline-primary fw-semibold">
                            <i class="bi bi-camera me-1"></i> Ambil Foto &amp; Pratinjau Hasil
                        </button>
                    </div>

                    <!-- Pratinjau Hasil Tangkapan -->
                    <div id="capturePreviewWrapper" class="d-none mb-3 text-center">
                        <div class="small fw-semibold text-success mb-1"><i class="bi bi-check-circle me-1"></i>Hasil tangkapan siap disimpan:</div>
                        <img id="capturePreviewImg" class="img-fluid rounded border shadow-sm" style="max-height: 180px;" alt="Pratinjau Hasil">
                    </div>

                    <div class="mb-3">
                        <label for="catatan_kecocokan" class="form-label fw-semibold">Catatan Kecocokan</label>
                        <textarea id="catatan_kecocokan" name="catatan_kecocokan" rows="2" class="form-control" placeholder="Contoh: Warna dan potongan pas di bahu, cocok untuk casual.">{{ old('catatan_kecocokan') }}</textarea>
                    </div>

                    <button type="submit" id="btnSubmitTryOn" class="btn btn-success w-100 fw-semibold" disabled>
                        <span id="submitSpinner" class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        <i class="bi bi-cloud-check me-1" id="submitIcon"></i> Simpan &amp; Render Sesi Try-On
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Canvas tersembunyi untuk menangkap frame kamera dan komposisi 2D -->
<canvas id="rawCanvas" class="d-none"></canvas>
<canvas id="compositeCanvas" class="d-none"></canvas>

<!-- Tabel Riwayat Sesi Try-On (FR-12) -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Sesi Virtual Try-On Terbaru</h5>
        <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $riwayatList->count() }} Riwayat</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Pengguna</th>
                        <th>Detail Baju &amp; Kategori</th>
                        <th>Foto Kamera Asli</th>
                        <th>Foto Hasil Try-On</th>
                        <th>Mode / Status</th>
                        <th class="pe-3">Catatan Kecocokan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatList as $sesi)
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('pengguna.show', $sesi->pengguna->id) }}" class="fw-semibold text-decoration-none">
                                    {{ $sesi->pengguna->nama }}
                                </a>
                                <div class="small text-muted">{{ $sesi->created_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $sesi->pakaian->nama_baju }}</div>
                                <div class="small text-muted mb-1">{{ $sesi->pakaian->sumber_marketplace }} &bull; Rp {{ number_format($sesi->pakaian->harga, 0, ',', '.') }}</div>
                                @foreach ($sesi->pakaian->kategori as $kat)
                                    <span class="badge bg-info-subtle text-info-emphasis">{{ $kat->nama_kategori }}</span>
                                @endforeach
                            </td>
                            <td>
                                <a href="{{ asset('storage/' . $sesi->foto_kamera) }}" target="_blank" title="Lihat Foto Asli">
                                    <img src="{{ asset('storage/' . $sesi->foto_kamera) }}" alt="Foto Kamera" class="history-thumb">
                                </a>
                            </td>
                            <td>
                                @if ($sesi->hasil_ai)
                                    <a href="{{ asset('storage/' . $sesi->hasil_ai) }}" target="_blank" title="Lihat Hasil Try-On">
                                        <img src="{{ asset('storage/' . $sesi->hasil_ai) }}" alt="Hasil Try-On" class="history-thumb">
                                    </a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $sesi->status === 'selesai_ai' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $sesi->status === 'selesai_ai' ? 'AI IDM-VTON' : 'Canvas 2D Fallback' }}
                                </span>
                            </td>
                            <td class="pe-3">{{ $sesi->catatan_kecocokan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-images fs-1 d-block mb-2"></i>
                                Belum ada riwayat sesi virtual try-on. Nyalakan kamera dan coba pakaian pertama Anda di atas!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const video = document.getElementById('cameraVideo');
    const uploadedBodyPreview = document.getElementById('uploadedBodyPreview');
    const placeholder = document.getElementById('cameraPlaceholder');
    const garmentOverlay = document.getElementById('garmentOverlay');

    const btnStart = document.getElementById('btnStartCamera');
    const btnStop = document.getElementById('btnStopCamera');
    const toggleMirror = document.getElementById('toggleMirror');
    const toggleAutoBlend = document.getElementById('toggleAutoBlend');
    const fallbackPhotoInput = document.getElementById('fallbackPhotoInput');

    const pakaianSelect = document.getElementById('pakaian_id');
    const rangeScale = document.getElementById('rangeScale');
    const rangeX = document.getElementById('rangeX');
    const rangeY = document.getElementById('rangeY');
    const valScale = document.getElementById('valScale');
    const valX = document.getElementById('valX');
    const valY = document.getElementById('valY');

    const btnCapture = document.getElementById('btnCapture');
    const btnSubmit = document.getElementById('btnSubmitTryOn');
    const tryOnForm = document.getElementById('tryOnForm');
    const submitSpinner = document.getElementById('submitSpinner');
    const submitIcon = document.getElementById('submitIcon');

    const rawCanvas = document.getElementById('rawCanvas');
    const compositeCanvas = document.getElementById('compositeCanvas');
    const fotoKameraInput = document.getElementById('fotoKameraBase64');
    const hasilCanvasInput = document.getElementById('hasilCanvasBase64');
    const capturePreviewWrapper = document.getElementById('capturePreviewWrapper');
    const capturePreviewImg = document.getElementById('capturePreviewImg');

    let mediaStream = null;
    let activeMode = 'none'; // 'camera' | 'image' | 'none'

    function updateOverlayStyle() {
        const scale = parseInt(rangeScale.value, 10);
        const posX = parseInt(rangeX.value, 10);
        const posY = parseInt(rangeY.value, 10);

        valScale.textContent = scale + '%';
        valX.textContent = posX + '%';
        valY.textContent = posY + '%';

        garmentOverlay.style.width = scale + '%';
        garmentOverlay.style.left = posX + '%';
        garmentOverlay.style.top = posY + '%';
        garmentOverlay.style.transform = 'translate(-50%, -50%)';
        garmentOverlay.classList.toggle('garment-multiply', toggleAutoBlend.checked);
    }

    function updateSelectedGarment() {
        const selectedOption = pakaianSelect.options[pakaianSelect.selectedIndex];
        const imgUrl = selectedOption ? selectedOption.getAttribute('data-img') : null;

        if (imgUrl) {
            garmentOverlay.crossOrigin = 'anonymous';
            garmentOverlay.src = imgUrl;
            garmentOverlay.classList.remove('d-none');
            updateOverlayStyle();
        } else {
            garmentOverlay.removeAttribute('src');
            garmentOverlay.classList.add('d-none');
        }
    }

    async function startCamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Browser Anda tidak mendukung HTML5 Camera API. Gunakan fitur unggah foto tubuh di bawah.');
            return;
        }

        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 960 }, height: { ideal: 720 } },
                audio: false
            });
            video.srcObject = mediaStream;
            video.classList.remove('d-none');
            uploadedBodyPreview.classList.add('d-none');
            placeholder.classList.add('d-none');
            activeMode = 'camera';

            btnStart.disabled = true;
            btnStop.disabled = false;
        } catch (err) {
            alert('Tidak dapat mengakses kamera: ' + err.message + '. Anda dapat mengunggah foto tubuh sementara sebagai alternatif.');
        }
    }

    function stopCamera() {
        if (mediaStream) {
            mediaStream.getTracks().forEach(track => track.stop());
            mediaStream = null;
        }
        video.srcObject = null;
        video.classList.add('d-none');
        if (activeMode === 'camera') {
            placeholder.classList.remove('d-none');
            activeMode = 'none';
        }
        btnStart.disabled = false;
        btnStop.disabled = true;
    }

    toggleMirror.addEventListener('change', function () {
        video.classList.toggle('studio-mirror', toggleMirror.checked);
    });

    fallbackPhotoInput.addEventListener('change', function (e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;

        stopCamera();
        const reader = new FileReader();
        reader.onload = function (evt) {
            uploadedBodyPreview.src = evt.target.result;
            uploadedBodyPreview.classList.remove('d-none');
            placeholder.classList.add('d-none');
            activeMode = 'image';
        };
        reader.readAsDataURL(file);
    });

    btnStart.addEventListener('click', startCamera);
    btnStop.addEventListener('click', stopCamera);

    pakaianSelect.addEventListener('change', updateSelectedGarment);
    rangeScale.addEventListener('input', updateOverlayStyle);
    rangeX.addEventListener('input', updateOverlayStyle);
    rangeY.addEventListener('input', updateOverlayStyle);
    toggleAutoBlend.addEventListener('change', updateOverlayStyle);

    btnCapture.addEventListener('click', function () {
        if (activeMode === 'none') {
            alert('Silakan nyalakan kamera atau unggah foto tubuh terlebih dahulu.');
            return;
        }
        if (!pakaianSelect.value) {
            alert('Silakan pilih pakaian yang ingin dicoba terlebih dahulu.');
            return;
        }

        const width = activeMode === 'camera'
            ? (video.videoWidth || 800)
            : (uploadedBodyPreview.naturalWidth || 800);
        const height = activeMode === 'camera'
            ? (video.videoHeight || 600)
            : (uploadedBodyPreview.naturalHeight || 600);

        rawCanvas.width = width;
        rawCanvas.height = height;
        const rawCtx = rawCanvas.getContext('2d');

        if (activeMode === 'camera' && toggleMirror.checked) {
            rawCtx.save();
            rawCtx.translate(width, 0);
            rawCtx.scale(-1, 1);
            rawCtx.drawImage(video, 0, 0, width, height);
            rawCtx.restore();
        } else if (activeMode === 'camera') {
            rawCtx.drawImage(video, 0, 0, width, height);
        } else {
            rawCtx.drawImage(uploadedBodyPreview, 0, 0, width, height);
        }

        const rawDataUrl = rawCanvas.toDataURL('image/png');
        fotoKameraInput.value = rawDataUrl;

        // Gambar komposisi Canvas 2D (tubuh + pakaian overlay)
        compositeCanvas.width = width;
        compositeCanvas.height = height;
        const compCtx = compositeCanvas.getContext('2d');
        compCtx.drawImage(rawCanvas, 0, 0);

        if (garmentOverlay.complete && garmentOverlay.naturalWidth > 0) {
            const scaleRatio = parseInt(rangeScale.value, 10) / 100;
            const targetW = width * scaleRatio;
            const aspect = garmentOverlay.naturalHeight / garmentOverlay.naturalWidth;
            const targetH = targetW * aspect;

            const centerX = (parseInt(rangeX.value, 10) / 100) * width;
            const centerY = (parseInt(rangeY.value, 10) / 100) * height;

            compCtx.save();
            if (toggleAutoBlend.checked) {
                compCtx.globalCompositeOperation = 'multiply';
            }
            compCtx.drawImage(
                garmentOverlay,
                centerX - targetW / 2,
                centerY - targetH / 2,
                targetW,
                targetH
            );
            compCtx.restore();
        }

        const compositeDataUrl = compositeCanvas.toDataURL('image/png');
        hasilCanvasInput.value = compositeDataUrl;

        capturePreviewImg.src = compositeDataUrl;
        capturePreviewWrapper.classList.remove('d-none');
        btnSubmit.disabled = false;
    });

    tryOnForm.addEventListener('submit', function (e) {
        if (!fotoKameraInput.value) {
            e.preventDefault();
            alert('Silakan klik "Ambil Foto & Pratinjau Hasil" terlebih dahulu.');
            return;
        }
        btnSubmit.disabled = true;
        submitSpinner.classList.remove('d-none');
        submitIcon.classList.add('d-none');
    });

    updateSelectedGarment();
    updateOverlayStyle();
});
</script>
@endsection
