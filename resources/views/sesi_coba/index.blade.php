@extends('layouts.app')

@section('title', 'Studio Try-On — Virtual FitCheck')

@push('styles')
<style>
    .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }
    .status-dot-pulse {
        background-color: #10b981;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5);
        animation: vfPulse 2s infinite;
    }
    @keyframes vfPulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.45); }
        70% { box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    .studio-viewport {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: radial-gradient(circle at 50% 35%, #18223d 0%, #090d1a 78%);
        border-radius: 0.95rem;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid transparent;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .studio-viewport.drag-over {
        border-color: #6366f1;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.22);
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
        cursor: grab;
        user-select: none;
        touch-action: none;
        max-width: 92%;
        max-height: 92%;
        transition: opacity 0.15s ease, filter 0.15s ease;
        filter: drop-shadow(0 10px 18px rgba(0, 0, 0, 0.24));
    }
    .garment-overlay:active {
        cursor: grabbing;
    }
    .garment-multiply {
        mix-blend-mode: multiply;
        filter: none;
    }
    .studio-placeholder {
        color: #94a3b8;
        text-align: center;
        padding: 1.5rem;
        max-width: 300px;
    }
    .studio-hint-pill {
        position: absolute;
        bottom: 0.75rem;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(15, 23, 42, 0.68);
        backdrop-filter: blur(6px);
        color: #e2e8f0;
        font-size: 0.74rem;
        padding: 0.3rem 0.75rem;
        border-radius: 999px;
        pointer-events: none;
        white-space: nowrap;
        border: 1px solid rgba(255, 255, 255, 0.12);
    }
    .studio-loading-overlay {
        position: absolute;
        inset: 0;
        background: rgba(9, 13, 26, 0.86);
        backdrop-filter: blur(6px);
        color: #ffffff;
        z-index: 25;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 1.5rem;
    }

    /* Strip pilih baju visual */
    .garment-strip {
        display: flex;
        gap: 0.6rem;
        overflow-x: auto;
        padding: 0.15rem 0.1rem 0.45rem;
        scrollbar-width: thin;
    }
    .garment-chip {
        flex: 0 0 auto;
        width: 84px;
        padding: 0.45rem;
        border-radius: 0.8rem;
        border: 1.5px solid rgba(15, 23, 42, 0.09);
        background: #ffffff;
        cursor: pointer;
        text-align: center;
        transition: all 0.16s ease;
    }
    .garment-chip:hover {
        border-color: rgba(79, 70, 229, 0.45);
        transform: translateY(-2px);
    }
    .garment-chip.active {
        border-color: var(--vf-accent);
        background: rgba(79, 70, 229, 0.06);
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.12);
    }
    .garment-chip img {
        width: 100%;
        height: 52px;
        object-fit: contain;
    }
    .garment-chip-name {
        display: block;
        font-size: 0.7rem;
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 0.28rem;
    }
    .garment-chip-price {
        display: block;
        font-size: 0.65rem;
        color: #64748b;
    }

    .inspector-step-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 700;
        color: #64748b;
    }

    /* Komponen Perbandingan Before-After */
    .ba-container {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        overflow: hidden;
        border-radius: 0.85rem;
        background: #090d1a;
        user-select: none;
        touch-action: none;
        border: 1px solid rgba(15, 23, 42, 0.1);
    }
    .ba-image {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #090d1a;
    }
    .ba-after-wrapper {
        position: absolute;
        inset: 0;
        overflow: hidden;
        clip-path: inset(0 0 0 50%);
    }
    .ba-divider {
        position: absolute;
        top: 0;
        bottom: 0;
        left: 50%;
        width: 2.5px;
        background: #ffffff;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
        transform: translateX(-50%);
        pointer-events: none;
        z-index: 5;
    }
    .ba-handle {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: var(--vf-accent);
        color: #ffffff;
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.35);
    }
    .ba-label {
        position: absolute;
        top: 0.6rem;
        z-index: 6;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 0.2rem 0.58rem;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.72);
        backdrop-filter: blur(4px);
        color: #ffffff;
        pointer-events: none;
    }
    .ba-label-before { left: 0.6rem; }
    .ba-label-after { right: 0.6rem; }

    /* Lookbook Riwayat Card */
    .lookbook-media {
        position: relative;
        aspect-ratio: 4 / 3;
        background: #0f172a;
        overflow: hidden;
        border-top-left-radius: var(--vf-radius);
        border-top-right-radius: var(--vf-radius);
    }
    .lookbook-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }
    .lookbook-card:hover .lookbook-media img {
        transform: scale(1.03);
    }
    .lookbook-badge {
        position: absolute;
        top: 0.75rem;
        left: 0.75rem;
        backdrop-filter: blur(6px);
        font-size: 0.72rem;
    }
    .lookbook-compare-btn {
        position: absolute;
        bottom: 0.75rem;
        right: 0.75rem;
        background: rgba(15, 23, 42, 0.75);
        backdrop-filter: blur(6px);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.16);
        font-size: 0.75rem;
        border-radius: 999px;
        padding: 0.3rem 0.75rem;
    }
    .lookbook-compare-btn:hover {
        background: rgba(15, 23, 42, 0.92);
        color: #ffffff;
    }

    @media (max-width: 767.98px) {
        .studio-viewport,
        .ba-container {
            aspect-ratio: 3 / 4;
        }
    }
</style>
@endpush

@section('content')
<!-- Header Ringkas -->
<div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1" style="letter-spacing: -0.02em;">Virtual Try-On Studio</h1>
        <p class="text-muted small mb-0">Coba pakaian marketplace langsung melalui kamera atau unggah foto tubuh.</p>
    </div>
    <div>
        @if (config('services.replicate.token'))
            <span class="badge rounded-pill bg-white border text-dark px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2">
                <span class="status-dot status-dot-pulse"></span> AI IDM-VTON Ready
            </span>
        @else
            <span class="badge rounded-pill bg-white border text-secondary px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2">
                <span class="status-dot bg-primary"></span> Canvas 2D Studio
            </span>
        @endif
    </div>
</div>

<!-- Studio Workspace -->
<div class="row g-4 mb-5 align-items-start">
    <!-- Kolom Kiri: Layar Studio -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body p-3">
                <div class="studio-viewport mb-3" id="studioViewport">
                    <video id="cameraVideo" class="studio-media studio-mirror d-none" autoplay playsinline muted></video>
                    <img id="uploadedBodyPreview" class="studio-media d-none" alt="Pratinjau Foto Tubuh">

                    <div id="cameraPlaceholder" class="studio-placeholder">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                             style="width: 64px; height: 64px; background: rgba(255, 255, 255, 0.06); border: 1px dashed rgba(255, 255, 255, 0.2);">
                            <i class="bi bi-camera fs-3 text-white-50"></i>
                        </div>
                        <div class="fw-semibold text-white mb-1">Siap Mencoba Pakaian</div>
                        <small class="d-block text-white-50">Nyalakan kamera, pilih foto dari galeri, atau seret gambar ke area ini.</small>
                    </div>

                    <img id="garmentOverlay" class="garment-overlay d-none" alt="Overlay Pakaian">
                    <div id="dragHintPill" class="studio-hint-pill d-none">
                        <i class="bi bi-arrows-move me-1"></i>Geser baju langsung di layar
                    </div>

                    <!-- Indikator Loading Render AI -->
                    <div id="studioLoadingOverlay" class="studio-loading-overlay d-none" aria-live="polite">
                        <div class="spinner-border text-light mb-3" style="width: 2.75rem; height: 2.75rem;" role="status">
                            <span class="visually-hidden">Memproses...</span>
                        </div>
                        <h6 class="fw-bold mb-1" id="loadingTitle">Memproses Try-On...</h6>
                        <p class="small text-white-50 mb-0" id="loadingSubtitle">Mohon tunggu sebentar.</p>
                    </div>
                </div>

                <!-- Bar Kontrol Kamera & Sumber Foto -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" id="btnStartCamera" class="btn btn-sm btn-primary px-3">
                            <i class="bi bi-camera-video me-1"></i> Kamera
                        </button>
                        <button type="button" id="btnStopCamera" class="btn btn-sm btn-outline-danger px-3 d-none">
                            <i class="bi bi-stop-circle me-1"></i> Matikan
                        </button>

                        <label for="fallbackPhotoInput" class="btn btn-sm btn-light border mb-0" style="cursor: pointer;">
                            <i class="bi bi-image me-1"></i> Galeri
                        </label>
                        <input type="file" id="fallbackPhotoInput" class="d-none" accept="image/png,image/jpeg,image/webp">

                        <button type="button" id="btnUseProfilePhoto" class="btn btn-sm btn-light border d-none">
                            <i class="bi bi-person-square me-1"></i> Foto Profil
                        </button>
                        <button type="button" id="btnClearPhoto" class="btn btn-sm btn-light border d-none" title="Reset layar">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </button>

                        <div class="form-check form-switch mb-0 ms-1">
                            <input class="form-check-input" type="checkbox" id="toggleMirror" checked>
                            <label class="form-check-label small text-muted" for="toggleMirror">Mirror</label>
                        </div>
                    </div>

                    <button type="button" id="btnCapture" class="btn btn-sm btn-ink px-3 py-2">
                        <i class="bi bi-camera-fill me-1"></i> Ambil Foto
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Inspector & Simpan -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body p-3 p-md-4">
                <form id="tryOnForm" action="{{ route('sesi-coba.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="foto_kamera_base64" id="fotoKameraBase64">
                    <input type="hidden" name="hasil_canvas_base64" id="hasilCanvasBase64">

                    <div class="inspector-step-label mb-2">1 &middot; Profil &amp; Busana</div>

                    <div class="mb-3">
                        <label for="pengguna_id" class="form-label small fw-semibold mb-1">Pengguna</label>
                        <select id="pengguna_id" name="pengguna_id" class="form-select" required>
                            <option value="">-- Pilih Pengguna --</option>
                            @foreach ($penggunaList as $pengguna)
                                <option value="{{ $pengguna->id }}"
                                        data-foto-tubuh="{{ $pengguna->foto_tubuh ? asset('storage/' . $pengguna->foto_tubuh) : '' }}"
                                        {{ old('pengguna_id') == $pengguna->id ? 'selected' : '' }}>
                                    {{ $pengguna->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="pakaian_id" class="form-label small fw-semibold mb-1">Pakaian</label>
                        <select id="pakaian_id" name="pakaian_id" class="form-select mb-2" required>
                            <option value="">-- Pilih Pakaian --</option>
                            @foreach ($pakaianList as $baju)
                                <option value="{{ $baju->id }}"
                                        data-img="{{ asset('storage/' . $baju->gambar_baju) }}"
                                        data-is-svg="{{ str_ends_with(strtolower($baju->gambar_baju), '.svg') ? '1' : '0' }}"
                                        {{ (string) old('pakaian_id', $selectedPakaianId) === (string) $baju->id ? 'selected' : '' }}>
                                    {{ $baju->nama_baju }} ({{ $baju->sumber_marketplace }} &bull; Rp {{ number_format($baju->harga, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>

                        @if ($pakaianList->isNotEmpty())
                            <div class="garment-strip" id="garmentStrip">
                                @foreach ($pakaianList as $baju)
                                    <button type="button"
                                            class="garment-chip {{ (string) old('pakaian_id', $selectedPakaianId) === (string) $baju->id ? 'active' : '' }}"
                                            data-id="{{ $baju->id }}"
                                            title="{{ $baju->nama_baju }}">
                                        <img src="{{ asset('storage/' . $baju->gambar_baju) }}" alt="{{ $baju->nama_baju }}">
                                        <span class="garment-chip-name">{{ $baju->nama_baju }}</span>
                                        <span class="garment-chip-price">Rp {{ number_format($baju->harga / 1000, 0, ',', '.') }}rb</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div id="svgNotice" class="d-none small text-muted mt-1">
                            <i class="bi bi-info-circle me-1"></i>Baju contoh (.svg) dirender menggunakan Canvas 2D lokal.
                        </div>
                    </div>

                    <hr class="my-3 opacity-25">

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="inspector-step-label">2 &middot; Penyesuaian</span>
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="toggleAutoBlend" checked>
                                <label class="form-check-label small" for="toggleAutoBlend">Auto-Blend</label>
                            </div>
                            <button type="button" id="btnResetOverlay" class="btn btn-link btn-sm p-0 text-decoration-none small text-accent">Reset</button>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 mb-3" style="background-color: #f8fafc; border: 1px solid rgba(15, 23, 42, 0.06);">
                        <div class="mb-2">
                            <label for="rangeScale" class="form-label small mb-0 d-flex justify-content-between text-muted">
                                <span>Ukuran</span><span id="valScale" class="fw-semibold text-dark">55%</span>
                            </label>
                            <input type="range" class="form-range" id="rangeScale" min="20" max="110" value="55">
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <label for="rangeX" class="form-label small mb-0 d-flex justify-content-between text-muted">
                                    <span>Posisi X</span><span id="valX" class="fw-semibold text-dark">50%</span>
                                </label>
                                <input type="range" class="form-range" id="rangeX" min="10" max="90" value="50">
                            </div>
                            <div class="col-6">
                                <label for="rangeY" class="form-label small mb-0 d-flex justify-content-between text-muted">
                                    <span>Posisi Y</span><span id="valY" class="fw-semibold text-dark">52%</span>
                                </label>
                                <input type="range" class="form-range" id="rangeY" min="10" max="90" value="52">
                            </div>
                        </div>
                    </div>

                    <!-- Pratinjau Before-After setelah Ambil Foto -->
                    <div id="capturePreviewWrapper" class="d-none mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold text-success">
                                <i class="bi bi-check-circle-fill me-1"></i>Hasil Siap Disimpan
                            </span>
                            <button type="button" id="btnDownloadPreview" class="btn btn-sm btn-light border">
                                <i class="bi bi-download me-1"></i> Unduh
                            </button>
                        </div>

                        <div class="ba-container mb-2" id="studioBaContainer">
                            <img id="studioBaBefore" class="ba-image" alt="Foto Asli">
                            <div class="ba-after-wrapper" id="studioBaAfterWrapper">
                                <img id="studioBaAfter" class="ba-image" alt="Pratinjau Try-On">
                            </div>
                            <div class="ba-divider" id="studioBaDivider">
                                <div class="ba-handle"><i class="bi bi-arrows-expand-vertical" style="transform: rotate(90deg);"></i></div>
                            </div>
                            <span class="ba-label ba-label-before">Before</span>
                            <span class="ba-label ba-label-after">After</span>
                        </div>
                        <input type="range" class="form-range" id="studioBaRange" min="0" max="100" value="50" aria-label="Geser perbandingan Before dan After">
                    </div>

                    @if (config('services.replicate.token'))
                        <div class="mb-3">
                            <label for="render_mode" class="form-label small fw-semibold text-muted mb-1">Mode Render</label>
                            <select id="render_mode" name="render_mode" class="form-select form-select-sm">
                                <option value="auto" selected>AI IDM-VTON (Auto Fallback)</option>
                                <option value="fallback">Canvas 2D Cepat</option>
                            </select>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="catatan_kecocokan" class="form-label small fw-semibold mb-1">Catatan (Opsional)</label>
                        <textarea id="catatan_kecocokan" name="catatan_kecocokan" rows="2" class="form-control" placeholder="Contoh: Warna cocok dan potongan pas di bahu.">{{ old('catatan_kecocokan') }}</textarea>
                    </div>

                    <button type="submit" id="btnSubmitTryOn" class="btn btn-primary w-100 py-2" disabled>
                        <span id="submitSpinner" class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        <i class="bi bi-check2-circle me-1" id="submitIcon"></i>
                        <span id="submitBtnText">Simpan Sesi Try-On</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Canvas tersembunyi -->
<canvas id="rawCanvas" class="d-none"></canvas>
<canvas id="compositeCanvas" class="d-none"></canvas>

<!-- Lookbook Riwayat Try-On -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h5 fw-bold mb-0">Riwayat Try-On</h2>
        <p class="small text-muted mb-0">Klik gambar untuk membandingkan Before &amp; After secara langsung.</p>
    </div>
    <span class="badge rounded-pill bg-white border text-dark px-3 py-2">{{ $riwayatList->count() }} Sesi</span>
</div>

@if ($riwayatList->isEmpty())
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light mb-3" style="width: 56px; height: 56px;">
                <i class="bi bi-images fs-4 text-secondary"></i>
            </div>
            <div class="fw-semibold text-dark mb-1">Belum ada riwayat sesi virtual try-on</div>
            <p class="small text-muted mb-0">Ambil foto di studio di atas untuk melihat hasil try-on Anda tersimpan di sini.</p>
        </div>
    </div>
@else
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @foreach ($riwayatList as $sesi)
            @php
                $beforeUrl = asset('storage/' . $sesi->foto_kamera);
                $afterUrl = $sesi->hasil_ai ? asset('storage/' . $sesi->hasil_ai) : $beforeUrl;
                $downloadUrl = route('sesi-coba.download', $sesi);
            @endphp
            <div class="col">
                <div class="card h-100 card-hover lookbook-card">
                    <div class="lookbook-media">
                        <img src="{{ $afterUrl }}" alt="{{ $sesi->pakaian->nama_baju }}">
                        <span class="badge rounded-pill lookbook-badge {{ $sesi->status === 'selesai_ai' ? 'bg-success' : 'bg-dark bg-opacity-75' }}">
                            {{ $sesi->status === 'selesai_ai' ? 'AI IDM-VTON' : 'Canvas 2D' }}
                        </span>
                        <button type="button"
                                class="btn btn-sm lookbook-compare-btn btn-open-compare"
                                data-before="{{ $beforeUrl }}"
                                data-after="{{ $afterUrl }}"
                                data-title="{{ $sesi->pakaian->nama_baju }}"
                                data-user="{{ $sesi->pengguna->nama }}"
                                data-status="{{ $sesi->status === 'selesai_ai' ? 'AI IDM-VTON' : 'Canvas 2D' }}"
                                data-note="{{ $sesi->catatan_kecocokan ?: '-' }}"
                                data-download="{{ $downloadUrl }}">
                            <i class="bi bi-layout-split me-1"></i> Before–After
                        </button>
                    </div>

                    <div class="card-body d-flex flex-column p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h6 class="fw-bold mb-0">{{ $sesi->pakaian->nama_baju }}</h6>
                            <span class="badge bg-light text-dark border fw-medium">{{ $sesi->pakaian->sumber_marketplace }}</span>
                        </div>

                        <div class="small text-muted mb-2">
                            <a href="{{ route('pengguna.show', $sesi->pengguna->id) }}" class="text-decoration-none fw-semibold text-accent">
                                {{ $sesi->pengguna->nama }}
                            </a>
                            &bull; {{ $sesi->created_at?->format('d M Y, H:i') }}
                        </div>

                        @if ($sesi->pakaian->kategori->isNotEmpty())
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @foreach ($sesi->pakaian->kategori as $kat)
                                    <span class="badge bg-accent-soft fw-medium">{{ $kat->nama_kategori }}</span>
                                @endforeach
                            </div>
                        @endif

                        <p class="small text-secondary mb-3 flex-grow-1">
                            {{ $sesi->catatan_kecocokan ?: 'Belum ada catatan kecocokan.' }}
                        </p>

                        <div class="d-flex align-items-center justify-content-between pt-2 border-top gap-2">
                            <a href="{{ $downloadUrl }}" class="btn btn-sm btn-light border flex-grow-1">
                                <i class="bi bi-download me-1"></i> Unduh
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border btn-edit-note"
                                    data-action="{{ route('sesi-coba.update', $sesi) }}"
                                    data-note="{{ $sesi->catatan_kecocokan }}"
                                    data-title="{{ $sesi->pakaian->nama_baju }}"
                                    title="Edit Catatan">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('sesi-coba.destroy', $sesi) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus riwayat sesi ini beserta file gambarnya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<!-- Modal Perbandingan Before-After -->
<div class="modal fade" id="compareModal" tabindex="-1" aria-labelledby="compareModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="compareModalLabel">Perbandingan Before–After</h5>
                    <div class="small text-muted" id="compareModalSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="ba-container mb-3" id="modalBaContainer">
                    <img id="modalBaBefore" class="ba-image" alt="Before">
                    <div class="ba-after-wrapper" id="modalBaAfterWrapper">
                        <img id="modalBaAfter" class="ba-image" alt="After">
                    </div>
                    <div class="ba-divider" id="modalBaDivider">
                        <div class="ba-handle"><i class="bi bi-arrows-expand-vertical" style="transform: rotate(90deg);"></i></div>
                    </div>
                    <span class="ba-label ba-label-before">Before</span>
                    <span class="ba-label ba-label-after">After</span>
                </div>

                <input type="range" class="form-range mb-3" id="modalBaRange" min="0" max="100" value="50" aria-label="Geser perbandingan">

                <div class="bg-light rounded-3 p-3 small">
                    <div class="mb-1"><strong>Mode:</strong> <span id="compareModalStatus"></span></div>
                    <div><strong>Catatan:</strong> <span id="compareModalNote"></span></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <a id="compareModalDownload" href="#" class="btn btn-primary">
                    <i class="bi bi-download me-1"></i> Unduh Hasil
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Catatan -->
<div class="modal fade" id="editNoteModal" tabindex="-1" aria-labelledby="editNoteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form id="editNoteForm" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="editNoteModalLabel">Edit Catatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2" id="editNoteGarmentName"></p>
                    <textarea id="editNoteTextarea" name="catatan_kecocokan" rows="3" class="form-control" maxlength="1000" placeholder="Tulis catatan kecocokan..."></textarea>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const hasReplicateToken = @json((bool) config('services.replicate.token'));

    const studioViewport = document.getElementById('studioViewport');
    const video = document.getElementById('cameraVideo');
    const uploadedBodyPreview = document.getElementById('uploadedBodyPreview');
    const placeholder = document.getElementById('cameraPlaceholder');
    const garmentOverlay = document.getElementById('garmentOverlay');
    const dragHintPill = document.getElementById('dragHintPill');
    const studioLoadingOverlay = document.getElementById('studioLoadingOverlay');
    const loadingTitle = document.getElementById('loadingTitle');
    const loadingSubtitle = document.getElementById('loadingSubtitle');

    const btnStart = document.getElementById('btnStartCamera');
    const btnStop = document.getElementById('btnStopCamera');
    const btnClearPhoto = document.getElementById('btnClearPhoto');
    const btnUseProfilePhoto = document.getElementById('btnUseProfilePhoto');
    const toggleMirror = document.getElementById('toggleMirror');
    const toggleAutoBlend = document.getElementById('toggleAutoBlend');
    const fallbackPhotoInput = document.getElementById('fallbackPhotoInput');

    const penggunaSelect = document.getElementById('pengguna_id');
    const pakaianSelect = document.getElementById('pakaian_id');
    const garmentChips = document.querySelectorAll('.garment-chip');
    const svgNotice = document.getElementById('svgNotice');

    const rangeScale = document.getElementById('rangeScale');
    const rangeX = document.getElementById('rangeX');
    const rangeY = document.getElementById('rangeY');
    const valScale = document.getElementById('valScale');
    const valX = document.getElementById('valX');
    const valY = document.getElementById('valY');
    const btnResetOverlay = document.getElementById('btnResetOverlay');

    const btnCapture = document.getElementById('btnCapture');
    const btnDownloadPreview = document.getElementById('btnDownloadPreview');
    const btnSubmit = document.getElementById('btnSubmitTryOn');
    const tryOnForm = document.getElementById('tryOnForm');
    const renderModeSelect = document.getElementById('render_mode');
    const submitSpinner = document.getElementById('submitSpinner');
    const submitIcon = document.getElementById('submitIcon');
    const submitBtnText = document.getElementById('submitBtnText');

    const rawCanvas = document.getElementById('rawCanvas');
    const compositeCanvas = document.getElementById('compositeCanvas');
    const fotoKameraInput = document.getElementById('fotoKameraBase64');
    const hasilCanvasInput = document.getElementById('hasilCanvasBase64');
    const capturePreviewWrapper = document.getElementById('capturePreviewWrapper');

    const studioBaBefore = document.getElementById('studioBaBefore');
    const studioBaAfter = document.getElementById('studioBaAfter');

    let mediaStream = null;
    let activeMode = 'none';

    function bindBeforeAfterSlider(containerId, afterWrapperId, dividerId, rangeInputId) {
        const container = document.getElementById(containerId);
        const afterWrapper = document.getElementById(afterWrapperId);
        const divider = document.getElementById(dividerId);
        const rangeInput = document.getElementById(rangeInputId);

        function applySplit(val) {
            const clamped = Math.max(0, Math.min(100, Number(val)));
            afterWrapper.style.clipPath = `inset(0 0 0 ${clamped}%)`;
            divider.style.left = `${clamped}%`;
            rangeInput.value = clamped;
        }

        rangeInput.addEventListener('input', () => applySplit(rangeInput.value));

        let dragging = false;
        function updateFromPointer(clientX) {
            const rect = container.getBoundingClientRect();
            if (rect.width <= 0) return;
            applySplit(((clientX - rect.left) / rect.width) * 100);
        }

        container.addEventListener('pointerdown', (e) => {
            dragging = true;
            container.setPointerCapture(e.pointerId);
            updateFromPointer(e.clientX);
        });
        container.addEventListener('pointermove', (e) => {
            if (dragging) updateFromPointer(e.clientX);
        });
        container.addEventListener('pointerup', () => { dragging = false; });
        container.addEventListener('pointercancel', () => { dragging = false; });

        return applySplit;
    }

    const setStudioBaSplit = bindBeforeAfterSlider('studioBaContainer', 'studioBaAfterWrapper', 'studioBaDivider', 'studioBaRange');
    const setModalBaSplit = bindBeforeAfterSlider('modalBaContainer', 'modalBaAfterWrapper', 'modalBaDivider', 'modalBaRange');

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

    // Geser baju langsung di layar studio (sinkron dengan slider X & Y)
    let isDraggingGarment = false;
    garmentOverlay.addEventListener('pointerdown', function (e) {
        isDraggingGarment = true;
        garmentOverlay.setPointerCapture(e.pointerId);
        e.preventDefault();
    });
    garmentOverlay.addEventListener('pointermove', function (e) {
        if (!isDraggingGarment) return;
        const rect = studioViewport.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return;
        const nextX = Math.round(Math.max(10, Math.min(90, ((e.clientX - rect.left) / rect.width) * 100)));
        const nextY = Math.round(Math.max(10, Math.min(90, ((e.clientY - rect.top) / rect.height) * 100)));
        rangeX.value = nextX;
        rangeY.value = nextY;
        updateOverlayStyle();
    });
    garmentOverlay.addEventListener('pointerup', () => { isDraggingGarment = false; });
    garmentOverlay.addEventListener('pointercancel', () => { isDraggingGarment = false; });

    function updateSelectedGarment() {
        const selectedOption = pakaianSelect.options[pakaianSelect.selectedIndex];
        const imgUrl = selectedOption ? selectedOption.getAttribute('data-img') : null;
        const selectedId = pakaianSelect.value;

        garmentChips.forEach(chip => {
            chip.classList.toggle('active', chip.dataset.id === selectedId);
        });

        if (imgUrl) {
            garmentOverlay.crossOrigin = 'anonymous';
            garmentOverlay.src = imgUrl;
            garmentOverlay.classList.remove('d-none');
            dragHintPill.classList.remove('d-none');
            svgNotice.classList.toggle('d-none', selectedOption.getAttribute('data-is-svg') !== '1');
            updateOverlayStyle();
        } else {
            garmentOverlay.removeAttribute('src');
            garmentOverlay.classList.add('d-none');
            dragHintPill.classList.add('d-none');
            svgNotice.classList.add('d-none');
        }
    }

    garmentChips.forEach(chip => {
        chip.addEventListener('click', function () {
            pakaianSelect.value = chip.dataset.id;
            updateSelectedGarment();
        });
    });

    function updateProfilePhotoButton() {
        const selectedOption = penggunaSelect.options[penggunaSelect.selectedIndex];
        const profilePhotoUrl = selectedOption ? selectedOption.getAttribute('data-foto-tubuh') : '';
        if (profilePhotoUrl) {
            btnUseProfilePhoto.dataset.url = profilePhotoUrl;
            btnUseProfilePhoto.classList.remove('d-none');
        } else {
            btnUseProfilePhoto.dataset.url = '';
            btnUseProfilePhoto.classList.add('d-none');
        }
    }

    function showUploadedBodyImage(url) {
        stopCamera();
        uploadedBodyPreview.crossOrigin = 'anonymous';
        uploadedBodyPreview.src = url;
        uploadedBodyPreview.classList.remove('d-none');
        placeholder.classList.add('d-none');
        btnClearPhoto.classList.remove('d-none');
        activeMode = 'image';
    }

    function loadBodyImageFile(file) {
        if (!file || !file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = (evt) => showUploadedBodyImage(evt.target.result);
        reader.readAsDataURL(file);
    }

    // Drag & Drop foto langsung ke area studio
    ['dragenter', 'dragover'].forEach(evtName => {
        studioViewport.addEventListener(evtName, function (e) {
            e.preventDefault();
            studioViewport.classList.add('drag-over');
        });
    });
    ['dragleave', 'drop'].forEach(evtName => {
        studioViewport.addEventListener(evtName, function (e) {
            e.preventDefault();
            studioViewport.classList.remove('drag-over');
        });
    });
    studioViewport.addEventListener('drop', function (e) {
        const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        loadBodyImageFile(file);
    });

    async function startCamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Browser tidak mendukung kamera. Gunakan tombol Galeri untuk memilih foto.');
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
            btnClearPhoto.classList.add('d-none');
            activeMode = 'camera';

            btnStart.classList.add('d-none');
            btnStop.classList.remove('d-none');
        } catch (err) {
            alert('Tidak dapat mengakses kamera: ' + err.message);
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
        btnStart.classList.remove('d-none');
        btnStop.classList.add('d-none');
    }

    function resetStudioViewport() {
        stopCamera();
        uploadedBodyPreview.removeAttribute('src');
        uploadedBodyPreview.classList.add('d-none');
        fallbackPhotoInput.value = '';
        placeholder.classList.remove('d-none');
        btnClearPhoto.classList.add('d-none');
        activeMode = 'none';
    }

    toggleMirror.addEventListener('change', () => {
        video.classList.toggle('studio-mirror', toggleMirror.checked);
    });

    fallbackPhotoInput.addEventListener('change', function (e) {
        const file = e.target.files && e.target.files[0];
        loadBodyImageFile(file);
    });

    btnUseProfilePhoto.addEventListener('click', () => {
        if (btnUseProfilePhoto.dataset.url) {
            showUploadedBodyImage(btnUseProfilePhoto.dataset.url);
        }
    });

    btnClearPhoto.addEventListener('click', resetStudioViewport);
    btnStart.addEventListener('click', startCamera);
    btnStop.addEventListener('click', stopCamera);

    penggunaSelect.addEventListener('change', updateProfilePhotoButton);
    pakaianSelect.addEventListener('change', updateSelectedGarment);
    rangeScale.addEventListener('input', updateOverlayStyle);
    rangeX.addEventListener('input', updateOverlayStyle);
    rangeY.addEventListener('input', updateOverlayStyle);
    toggleAutoBlend.addEventListener('change', updateOverlayStyle);

    btnResetOverlay.addEventListener('click', function () {
        rangeScale.value = 55;
        rangeX.value = 50;
        rangeY.value = 52;
        toggleAutoBlend.checked = true;
        updateOverlayStyle();
    });

    btnCapture.addEventListener('click', function () {
        if (activeMode === 'none') {
            alert('Nyalakan kamera atau pilih foto dari galeri terlebih dahulu.');
            return;
        }
        if (!pakaianSelect.value) {
            alert('Pilih pakaian yang ingin dicoba terlebih dahulu.');
            return;
        }

        const width = activeMode === 'camera' ? (video.videoWidth || 800) : (uploadedBodyPreview.naturalWidth || 800);
        const height = activeMode === 'camera' ? (video.videoHeight || 600) : (uploadedBodyPreview.naturalHeight || 600);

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

        compositeCanvas.width = width;
        compositeCanvas.height = height;
        const compCtx = compositeCanvas.getContext('2d');
        compCtx.drawImage(rawCanvas, 0, 0);

        if (garmentOverlay.complete && garmentOverlay.naturalWidth > 0) {
            const scaleRatio = parseInt(rangeScale.value, 10) / 100;
            const targetW = width * scaleRatio;
            const targetH = targetW * (garmentOverlay.naturalHeight / garmentOverlay.naturalWidth);
            const centerX = (parseInt(rangeX.value, 10) / 100) * width;
            const centerY = (parseInt(rangeY.value, 10) / 100) * height;

            compCtx.save();
            if (toggleAutoBlend.checked) compCtx.globalCompositeOperation = 'multiply';
            compCtx.drawImage(garmentOverlay, centerX - targetW / 2, centerY - targetH / 2, targetW, targetH);
            compCtx.restore();
        }

        const compositeDataUrl = compositeCanvas.toDataURL('image/png');
        hasilCanvasInput.value = compositeDataUrl;

        studioBaBefore.src = rawDataUrl;
        studioBaAfter.src = compositeDataUrl;
        setStudioBaSplit(50);
        capturePreviewWrapper.classList.remove('d-none');
        btnSubmit.disabled = false;
    });

    btnDownloadPreview.addEventListener('click', function () {
        if (!hasilCanvasInput.value) return;
        const link = document.createElement('a');
        link.href = hasilCanvasInput.value;
        link.download = 'virtual-fitcheck-pratinjau.png';
        document.body.appendChild(link);
        link.click();
        link.remove();
    });

    tryOnForm.addEventListener('submit', function (e) {
        if (!fotoKameraInput.value) {
            e.preventDefault();
            alert('Klik "Ambil Foto" terlebih dahulu.');
            return;
        }

        const usingAiMode = hasReplicateToken && (!renderModeSelect || renderModeSelect.value === 'auto');
        if (usingAiMode) {
            loadingTitle.textContent = 'Merender dengan AI IDM-VTON...';
            loadingSubtitle.textContent = 'Mohon tunggu ±15–45 detik hingga selesai.';
            submitBtnText.textContent = 'Memproses AI...';
        } else {
            loadingTitle.textContent = 'Menyimpan Sesi Try-On...';
            loadingSubtitle.textContent = 'Sedang menyimpan foto dan riwayat.';
            submitBtnText.textContent = 'Menyimpan...';
        }

        studioLoadingOverlay.classList.remove('d-none');
        btnSubmit.disabled = true;
        submitSpinner.classList.remove('d-none');
        submitIcon.classList.add('d-none');
    });

    const compareModalEl = document.getElementById('compareModal');
    const compareModal = compareModalEl ? new bootstrap.Modal(compareModalEl) : null;
    document.querySelectorAll('.btn-open-compare').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalBaBefore').src = btn.dataset.before;
            document.getElementById('modalBaAfter').src = btn.dataset.after;
            document.getElementById('compareModalLabel').textContent = btn.dataset.title || 'Perbandingan Before–After';
            document.getElementById('compareModalSubtitle').textContent = btn.dataset.user || '';
            document.getElementById('compareModalStatus').textContent = btn.dataset.status || '';
            document.getElementById('compareModalNote').textContent = btn.dataset.note || '-';
            document.getElementById('compareModalDownload').href = btn.dataset.download || '#';
            setModalBaSplit(50);
            if (compareModal) compareModal.show();
        });
    });

    const editNoteModalEl = document.getElementById('editNoteModal');
    const editNoteModal = editNoteModalEl ? new bootstrap.Modal(editNoteModalEl) : null;
    document.querySelectorAll('.btn-edit-note').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editNoteForm').action = btn.dataset.action;
            document.getElementById('editNoteGarmentName').textContent = btn.dataset.title || '';
            document.getElementById('editNoteTextarea').value = btn.dataset.note || '';
            if (editNoteModal) editNoteModal.show();
        });
    });

    updateProfilePhotoButton();
    updateSelectedGarment();
    updateOverlayStyle();
});
</script>
@endsection
