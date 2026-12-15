@extends('layouts.app')

@section('title', 'Studio Outfit AI — Virtual FitCheck')

@section('content')
@php
    $punyaFotoProfil = !empty($penggunaAktif->foto_tubuh) && str_contains($penggunaAktif->foto_tubuh, '/');
    $defaultModeTubuh = old('mode_tubuh', $punyaFotoProfil ? 'profil' : 'upload');

    $slotDefs = [
        'upper_body' => [
            'title' => 'Atasan',
            'icon' => 'bi-person-standing',
            'sub' => 'Kaos, Kemeja, Hoodie, Jaket',
            'placeholder' => 'Contoh: Hoodie Krem Oversize',
        ],
        'lower_body' => [
            'title' => 'Bawahan',
            'icon' => 'bi-scissors',
            'sub' => 'Celana Panjang, Pendek, Rok',
            'placeholder' => 'Contoh: Celana Cargo Hitam',
        ],
    ];
@endphp

<style>
    .studio-cam-stage {
        position: relative;
        background: #0d111a;
        border: 1px solid var(--fc-border);
        border-radius: 16px;
        overflow: hidden;
        width: 100%;
        max-width: 360px;
        aspect-ratio: 3 / 4;
        max-height: 410px;
        margin: 0 auto;
    }
    .studio-cam-stage video {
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
        align-items: center;
        justify-content: center;
    }
    .countdown-overlay {
        position: absolute;
        inset: 0;
        background: rgba(11, 15, 25, 0.65);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 4.5rem;
        font-weight: 800;
        color: #fff;
        z-index: 10;
    }
    .body-preview-frame {
        position: relative;
        border-radius: 16px;
        overflow: hidden;
        background: linear-gradient(180deg, var(--fc-surface-soft) 0%, rgba(79, 70, 229, 0.05) 100%);
        border: 1px solid var(--fc-border);
        max-height: 410px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .body-preview-frame img {
        max-height: 406px;
        width: 100%;
        object-fit: contain;
    }
    .slot-preview-box {
        width: 58px;
        height: 58px;
        border-radius: 12px;
        background: var(--fc-surface-soft);
        border: 1px solid var(--fc-border);
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .slot-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 3px;
    }
</style>

{{-- Header Studio --}}
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 fc-animate">
    <div>
        <div class="d-inline-flex align-items-center gap-2 small fw-bold text-uppercase mb-1" style="color: var(--fc-accent); letter-spacing: 0.06em;">
            <i class="bi bi-stars"></i> Virtual Fitting Room
        </div>
        <h1 class="h3 fw-extrabold mb-1">Studio Outfit AI</h1>
        <p class="fc-muted small mb-0">
            Halo <strong style="color: var(--fc-ink);">{{ $penggunaAktif->nama }}</strong> — pilih foto badan lalu padukan <strong>Atasan</strong> &amp; <strong>Bawahan</strong> secara instan.
        </p>
    </div>

    <div>
        @if (!empty($vtonGradioUrl))
            <span class="fc-status-pill">
                <span class="fc-pulse-dot"></span>
                <span>AI Colab Aktif</span>
                <span class="d-none d-sm-inline fc-muted fw-normal">&middot; {{ parse_url($vtonGradioUrl, PHP_URL_HOST) ?: $vtonGradioUrl }}</span>
            </span>
        @else
            <span class="fc-status-pill border-warning">
                <span class="rounded-circle bg-warning d-inline-block" style="width: 8px; height: 8px;"></span>
                <span>Server AI Belum Terhubung</span>
            </span>
        @endif
    </div>
</div>

@if (empty($vtonGradioUrl))
    <div class="alert alert-warning border-0 shadow-sm rounded-4 small mb-4 fc-animate">
        <i class="bi bi-plug me-1"></i>
        <strong>Server AI Colab belum diatur:</strong>
        Jalankan <code>colab_vton_server.ipynb</code> di Google Colab (GPU T4), tempel link <code>https://xxxx.gradio.live</code> ke <code>.env</code> (<code>VTON_GRADIO_URL=...</code>), lalu jalankan <code>php artisan config:clear</code>.
    </div>
@endif

{{-- Workspace Utama 2 Kolom --}}
<form method="POST" action="/sesi-coba" enctype="multipart/form-data" id="formTryOn">
    @csrf
    <input type="hidden" name="mode_tubuh" id="inputModeTubuh" value="{{ $defaultModeTubuh }}">
    <input type="hidden" name="mode_pakaian" id="inputModePakaian" value="pisah">
    <input type="hidden" name="foto_kamera_base64" id="inputFotoKamera">

    <div class="row g-4 mb-5 align-items-stretch">
        {{-- KOLOM KIRI: 1. FOTO BADAN --}}
        <div class="col-lg-5 fc-animate fc-delay-1">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fc-step-badge">1</span>
                        <span class="fw-bold">Foto Badan Anda</span>
                    </div>
                    <a href="/profil" class="btn btn-sm btn-fc-soft py-1 px-2" style="font-size: 0.78rem;">
                        <i class="bi bi-person-bounding-box me-1"></i>Ubah Profil
                    </a>
                </div>

                <div class="card-body d-flex flex-column">
                    <ul class="nav nav-pills nav-fill fc-segmented-tabs gap-1 mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $defaultModeTubuh === 'profil' ? 'active' : '' }}"
                                    id="tabTubuhProfil" data-bs-toggle="pill" data-bs-target="#paneTubuhProfil" type="button" role="tab">
                                <i class="bi bi-person-check me-1"></i>Profil
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $defaultModeTubuh === 'kamera' ? 'active' : '' }}"
                                    id="tabTubuhKamera" data-bs-toggle="pill" data-bs-target="#paneTubuhKamera" type="button" role="tab">
                                <i class="bi bi-camera-video me-1"></i>Kamera
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $defaultModeTubuh === 'upload' ? 'active' : '' }}"
                                    id="tabTubuhUpload" data-bs-toggle="pill" data-bs-target="#paneTubuhUpload" type="button" role="tab">
                                <i class="bi bi-upload me-1"></i>Upload
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content flex-grow-1 d-flex flex-column">
                        {{-- TAB PROFIL --}}
                        <div class="tab-pane fade {{ $defaultModeTubuh === 'profil' ? 'show active' : '' }}" id="paneTubuhProfil" role="tabpanel">
                            @if ($punyaFotoProfil)
                                <div class="body-preview-frame mb-3">
                                    <img src="{{ asset('storage/' . $penggunaAktif->foto_tubuh) }}"
                                         alt="Foto Profil {{ $penggunaAktif->nama }}"
                                         style="cursor: zoom-in;"
                                         data-zoom-img="{{ asset('storage/' . $penggunaAktif->foto_tubuh) }}"
                                         data-zoom-title="Foto Badan Utama — {{ $penggunaAktif->nama }}">
                                </div>
                                <div class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 small" style="background: var(--fc-emerald-soft); color: var(--fc-emerald);">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span>Foto badan siap pakai. Pilih item di kanan lalu klik <strong>Render</strong>.</span>
                                </div>
                            @else
                                <div class="text-center py-5 px-3 rounded-4 border border-dashed">
                                    <i class="bi bi-person-plus fs-1 fc-muted d-block mb-2"></i>
                                    <h6 class="fw-bold mb-1">Belum Ada Foto Badan Profil</h6>
                                    <p class="small fc-muted mb-3">Unggah foto badan sekali di halaman Profil atau gunakan tab Kamera / Upload di atas.</p>
                                    <a href="/profil" class="btn btn-sm btn-fc-primary px-3">Atur Foto Profil</a>
                                </div>
                            @endif
                        </div>

                        {{-- TAB KAMERA LIVE --}}
                        <div class="tab-pane fade {{ $defaultModeTubuh === 'kamera' ? 'show active' : '' }}" id="paneTubuhKamera" role="tabpanel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex gap-2">
                                    <button type="button" id="btnMulaiKamera" class="btn btn-sm btn-fc-primary px-3">
                                        <i class="bi bi-camera-video me-1"></i>Nyalakan
                                    </button>
                                    <button type="button" id="btnMatikanKamera" class="btn btn-sm btn-outline-danger" disabled>
                                        <i class="bi bi-stop-circle me-1"></i>Matikan
                                    </button>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="togglePanduan" checked>
                                    <label class="form-check-label small fc-muted" for="togglePanduan">Siluet</label>
                                </div>
                            </div>

                            <div class="studio-cam-stage mb-2">
                                <video id="videoKamera" autoplay playsinline muted></video>
                                <div id="panduanBadan" class="panduan-overlay d-none">
                                    <svg viewBox="0 0 300 400" class="w-100 h-100" style="opacity: 0.55;" aria-hidden="true">
                                        <rect x="20" y="16" width="260" height="368" rx="14" fill="none" stroke="#fff" stroke-width="1.5" stroke-dasharray="8 6" />
                                        <ellipse cx="150" cy="68" rx="26" ry="32" fill="none" stroke="#34D399" stroke-width="2" stroke-dasharray="5 4" />
                                        <path d="M 88 220 L 92 140 Q 96 108 124 102 L 176 102 Q 204 108 208 140 L 212 220 L 198 372 L 160 372 L 150 245 L 140 372 L 102 372 Z"
                                              fill="none" stroke="#34D399" stroke-width="2" stroke-dasharray="5 4" />
                                    </svg>
                                </div>
                                <div id="countdownOverlay" class="countdown-overlay d-none">3</div>
                                <div id="infoKamera" class="position-absolute top-50 start-50 translate-middle text-white-50 text-center px-3 w-100 small">
                                    <i class="bi bi-camera fs-2 d-block mb-2 opacity-75"></i>
                                    Klik <strong>Nyalakan</strong> untuk mengambil foto badan secara langsung.
                                </div>
                            </div>

                            <div class="d-flex gap-2 mb-2">
                                <button type="button" id="btnJepretKamera" class="btn btn-sm btn-fc-primary flex-grow-1" disabled>
                                    <i class="bi bi-camera-fill me-1"></i>Ambil Foto
                                </button>
                                <button type="button" id="btnTimerKamera" class="btn btn-sm btn-fc-soft px-3" disabled>
                                    <i class="bi bi-stopwatch me-1"></i>Timer 3s
                                </button>
                            </div>

                            <div id="previewKameraWrap" class="text-center d-none mt-2 p-2 rounded-3 border">
                                <div class="small fw-semibold text-success mb-1"><i class="bi bi-check-circle me-1"></i>Hasil jepretan siap dipakai</div>
                                <img id="previewKameraImg" alt="Hasil Jepretan" class="img-fluid rounded-3" style="max-height: 170px;">
                            </div>
                        </div>

                        {{-- TAB UPLOAD FOTO BADAN --}}
                        <div class="tab-pane fade {{ $defaultModeTubuh === 'upload' ? 'show active' : '' }}" id="paneTubuhUpload" role="tabpanel">
                            <div class="fc-dropzone mb-3">
                                <input type="file" name="foto_tubuh_upload" id="inputTubuhUpload" accept="image/*">
                                <i class="bi bi-cloud-arrow-up fs-2 d-block mb-1" style="color: var(--fc-accent);"></i>
                                <div class="fw-semibold small">Seret foto badan ke sini atau klik untuk memilih</div>
                                <div class="fc-muted" style="font-size: 0.76rem;">Disarankan foto berdiri menghadap depan (PNG/JPG/WEBP)</div>
                            </div>
                            <div id="previewTubuhWrap" class="d-none">
                                <div class="body-preview-frame">
                                    <img id="previewTubuhImg" alt="Pratinjau Foto Tubuh">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="wrapSimpanProfil" class="form-check mt-3 pt-2 border-top {{ $defaultModeTubuh === 'profil' ? 'd-none' : '' }}">
                        <input class="form-check-input" type="checkbox" name="simpan_ke_profil" value="1" id="checkSimpanProfil">
                        <label class="form-check-label small fc-muted" for="checkSimpanProfil">
                            Simpan foto baru ini sebagai Foto Profil utama saya
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: 2. PILIH & GABUNGKAN ATASAN + BAWAHAN --}}
        <div class="col-lg-7 fc-animate fc-delay-2">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fc-step-badge">2</span>
                        <span class="fw-bold">Pilih &amp; Gabungkan Item Outfit</span>
                    </div>
                    <span class="badge rounded-pill px-3 py-2" style="background: var(--fc-accent-soft); color: var(--fc-accent);">
                        <i class="bi bi-layers me-1"></i>Atasan &amp; Bawahan
                    </span>
                </div>

                <div class="card-body d-flex flex-column">
                    <p class="small fc-muted mb-3">
                        Isi <strong>1 item saja</strong> atau gabungkan <strong>Atasan + Bawahan sekaligus</strong>. Seret file foto langsung ke kartu atau klik gambar dari katalog.
                    </p>

                    <div class="row g-3 mb-3">
                        @foreach ($slotDefs as $slotKey => $meta)
                            @php
                                $katalogCocok = $pakaianList->filter(fn ($p) => ($p->jenis_item ?? 'upper_body') === $slotKey);
                                $katalogLain = $pakaianList->filter(fn ($p) => ($p->jenis_item ?? 'upper_body') !== $slotKey);
                                $quickItems = $katalogCocok->isNotEmpty() ? $katalogCocok : $pakaianList->take(6);
                            @endphp

                            <div class="col-md-6 slot-wrapper" data-slot="{{ $slotKey }}">
                                <div class="fc-slot-card h-100 d-flex flex-column" id="cardSlot_{{ $slotKey }}">
                                    {{-- Header Slot --}}
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="slot-preview-box" id="previewBox_{{ $slotKey }}">
                                                <i class="bi {{ $meta['icon'] }} fs-4 fc-muted" id="iconSlot_{{ $slotKey }}"></i>
                                                <img id="thumbSlot_{{ $slotKey }}" class="d-none" alt="Preview {{ $meta['title'] }}">
                                            </div>
                                            <div>
                                                <div class="fw-bold d-flex align-items-center gap-1">
                                                    <span>{{ $meta['title'] }}</span>
                                                    <span class="badge rounded-pill" style="background: var(--fc-emerald-soft); color: var(--fc-emerald); font-size: 0.64rem;">CatVTON</span>
                                                </div>
                                                <div class="fc-muted" style="font-size: 0.75rem;">{{ $meta['sub'] }}</div>
                                            </div>
                                        </div>

                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2 d-none btn-clear-slot"
                                                data-slot="{{ $slotKey }}" id="clearSlot_{{ $slotKey }}" title="Kosongkan slot">
                                            <i class="bi bi-x-lg" style="font-size: 0.72rem;"></i>
                                        </button>
                                    </div>

                                    {{-- Drag & Drop Upload Zone --}}
                                    <div class="fc-dropzone py-2 px-2 mb-2">
                                        <input type="file"
                                               name="items[{{ $slotKey }}][upload]"
                                               id="uploadSlot_{{ $slotKey }}"
                                               class="input-slot-upload"
                                               data-slot="{{ $slotKey }}"
                                               accept="image/*">
                                        <div class="small fw-semibold" id="dropLabel_{{ $slotKey }}">
                                            <i class="bi bi-cloud-upload me-1" style="color: var(--fc-accent);"></i>Unggah Foto {{ $meta['title'] }}
                                        </div>
                                        <div class="fc-muted" style="font-size: 0.7rem;">Klik atau seret gambar ke sini</div>
                                    </div>

                                    {{-- Quick-Pick Visual Katalog --}}
                                    @if ($quickItems->isNotEmpty())
                                        <div class="mb-2">
                                            <div class="fc-muted fw-semibold mb-1" style="font-size: 0.7rem;">Pilih cepat dari katalog:</div>
                                            <div class="fc-quick-strip">
                                                @foreach ($quickItems as $item)
                                                    @if (str_contains($item->gambar_baju, '/'))
                                                        <button type="button"
                                                                class="fc-quick-chip"
                                                                data-quick-slot="{{ $slotKey }}"
                                                                data-quick-id="{{ $item->id }}"
                                                                title="{{ $item->nama_baju }}">
                                                            <img src="{{ asset('storage/' . $item->gambar_baju) }}" alt="{{ $item->nama_baju }}">
                                                            <span>{{ $item->nama_baju }}</span>
                                                        </button>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Select Katalog Lengkap --}}
                                    <div class="mb-2">
                                        <select name="items[{{ $slotKey }}][pakaian_id]"
                                                id="katalogSlot_{{ $slotKey }}"
                                                class="form-select form-select-sm select-slot-katalog"
                                                data-slot="{{ $slotKey }}">
                                            <option value="">-- Semua item katalog --</option>
                                            @if ($katalogCocok->isNotEmpty())
                                                <optgroup label="Cocok ({{ $meta['title'] }})">
                                                    @foreach ($katalogCocok as $item)
                                                        <option value="{{ $item->id }}"
                                                                data-nama="{{ $item->nama_baju }}"
                                                                data-gambar="{{ str_contains($item->gambar_baju, '/') ? asset('storage/' . $item->gambar_baju) : '' }}"
                                                                {{ (string) old("items.{$slotKey}.pakaian_id") === (string) $item->id ? 'selected' : '' }}>
                                                            {{ $item->nama_baju }}
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                            @if ($katalogLain->isNotEmpty())
                                                <optgroup label="Item Katalog Lainnya">
                                                    @foreach ($katalogLain as $item)
                                                        <option value="{{ $item->id }}"
                                                                data-nama="{{ $item->nama_baju }}"
                                                                data-gambar="{{ str_contains($item->gambar_baju, '/') ? asset('storage/' . $item->gambar_baju) : '' }}"
                                                                {{ (string) old("items.{$slotKey}.pakaian_id") === (string) $item->id ? 'selected' : '' }}>
                                                            {{ $item->nama_baju }} ({{ $item->label_jenis }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        </select>
                                    </div>

                                    <input type="text"
                                           name="items[{{ $slotKey }}][nama]"
                                           class="form-control form-control-sm mt-auto"
                                           placeholder="Nama (opsional): {{ $meta['placeholder'] }}"
                                           value="{{ old("items.{$slotKey}.nama") }}">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Ringkasan Outfit & Tombol Render --}}
                    <div class="mt-auto pt-2">
                        <div class="p-3 rounded-4 mb-3" style="background: var(--fc-surface-soft); border: 1px solid var(--fc-border);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-bold"><i class="bi bi-check2-square me-1" style="color: var(--fc-accent);"></i>Ringkasan Outfit</span>
                                <span id="badgeJumlahItem" class="badge rounded-pill text-bg-secondary">0 item</span>
                            </div>
                            <div id="teksRingkasanOutfit" class="small fc-muted">
                                Belum ada item dipilih. Unggah atau pilih Atasan / Bawahan di atas.
                            </div>
                        </div>

                        <div class="mb-3">
                            <input type="text" name="catatan_kecocokan" class="form-control form-control-sm"
                                   placeholder="Catatan outfit (opsional), mis: Outfit kuliah santai" value="{{ old('catatan_kecocokan') }}">
                        </div>

                        <button type="button" id="btnRenderOutfit" class="btn btn-fc-primary w-100 py-3 fw-bold d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-stars fs-5"></i>
                            <span>Render Gabungan Outfit AI</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- Fullscreen Interactive AI Loading Overlay --}}
<div id="loadingAiBox" class="fc-render-overlay d-none" aria-live="polite">
    <div class="fc-render-modal-box">
        <div class="spinner-border mb-3" style="width: 3rem; height: 3rem; color: var(--fc-accent);" role="status">
            <span class="visually-hidden">Memproses...</span>
        </div>
        <h5 class="fw-bold mb-1" id="teksLoadingAi">Memproses Outfit dengan AI...</h5>
        <p class="small fc-muted mb-3" id="stepLoadingAi">Mengunggah foto tubuh dan item ke GPU Colab...</p>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill small fw-semibold" style="background: var(--fc-accent-soft); color: var(--fc-accent);">
            <i class="bi bi-clock"></i>
            <span id="timerLoadingAi">00:00</span>
        </div>
        <div class="fc-muted mt-3" style="font-size: 0.74rem;">Estimasi ±20–35 detik per item. Mohon jangan tutup halaman ini.</div>
    </div>
</div>

{{-- HASIL RENDER AI TERBARU (Interactive Before–After Showcase) --}}
@if ($hasilTerbaru && $hasilTerbaru->hasil_ai && str_contains($hasilTerbaru->hasil_ai, '/'))
<div class="card mb-5 fc-animate fc-delay-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="fc-pulse-dot"></span>
            <span class="fw-bold">Hasil Render AI Terbaru</span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-fc-soft px-3"
                    data-zoom-img="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}"
                    data-zoom-title="Hasil Render AI Terbaru">
                <i class="bi bi-arrows-fullscreen me-1"></i>Perbesar
            </button>
            <a href="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" download class="btn btn-sm btn-fc-primary px-3">
                <i class="bi bi-download me-1"></i>Unduh Hasil
            </a>
        </div>
    </div>
    <div class="card-body p-3 p-lg-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                @if ($hasilTerbaru->foto_kamera && str_contains($hasilTerbaru->foto_kamera, '/'))
                    <div class="fc-ba-wrap mx-auto" style="max-width: 440px;">
                        <img src="{{ asset('storage/' . $hasilTerbaru->foto_kamera) }}" class="fc-ba-img" alt="Foto Awal">
                        <div class="fc-ba-after-layer">
                            <img src="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" class="fc-ba-img" alt="Hasil Render AI">
                        </div>
                        <div class="fc-ba-line">
                            <div class="fc-ba-knob"><i class="bi bi-arrows-expand-vertical" style="transform: rotate(90deg);"></i></div>
                        </div>
                        <span class="fc-ba-pill fc-ba-pill-left">Before</span>
                        <span class="fc-ba-pill fc-ba-pill-right">Hasil AI</span>
                    </div>
                    <div class="mx-auto mt-2" style="max-width: 440px;">
                        <input type="range" class="form-range fc-ba-range" min="0" max="100" value="50" aria-label="Geser Before After">
                        <div class="text-center small fc-muted"><i class="bi bi-hand-index-thumb me-1"></i>Geser garis di tengah untuk melihat perbandingan Before–After</div>
                    </div>
                @else
                    <div class="text-center">
                        <img src="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" alt="Hasil Render AI" class="img-fluid rounded-4 border" style="max-height: 440px;">
                    </div>
                @endif
            </div>

            <div class="col-lg-6">
                <div class="small fw-bold text-uppercase mb-2" style="color: var(--fc-accent); letter-spacing: 0.05em;">Item yang Dikenakan</div>
                @if (!empty($hasilTerbaru->daftar_item) && is_array($hasilTerbaru->daftar_item))
                    <div class="row g-2 mb-3">
                        @foreach ($hasilTerbaru->daftar_item as $it)
                            <div class="col-6">
                                <div class="p-2 rounded-4 border d-flex align-items-center gap-2" style="background: var(--fc-surface-soft);">
                                    @if (!empty($it['gambar']) && str_contains($it['gambar'], '/'))
                                        <img src="{{ asset('storage/' . $it['gambar']) }}" alt="{{ $it['nama'] ?? 'Item' }}"
                                             class="rounded-3 border bg-white" style="width: 54px; height: 54px; object-fit: contain; padding: 3px; cursor: zoom-in;"
                                             data-zoom-img="{{ asset('storage/' . $it['gambar']) }}"
                                             data-zoom-title="{{ $it['nama'] ?? 'Item' }}">
                                    @endif
                                    <div class="overflow-hidden">
                                        <span class="badge rounded-pill mb-1" style="background: var(--fc-accent-soft); color: var(--fc-accent); font-size: 0.66rem;">
                                            {{ $it['label'] ?? $it['slot'] ?? 'Item' }}
                                        </span>
                                        <div class="small fw-bold text-truncate">{{ $it['nama'] ?? '-' }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif ($hasilTerbaru->pakaian?->gambar_baju && str_contains($hasilTerbaru->pakaian->gambar_baju, '/'))
                    <img src="{{ asset('storage/' . $hasilTerbaru->pakaian->gambar_baju) }}" alt="Item" class="rounded-3 border mb-3" style="max-height: 150px;">
                @endif

                <div class="p-3 rounded-4 border mb-3" style="background: var(--fc-surface-soft);">
                    <div class="small fc-muted mb-1"><i class="bi bi-chat-left-text me-1"></i>Catatan Kecocokan</div>
                    <div class="fw-semibold">{{ $hasilTerbaru->catatan_kecocokan ?: 'Belum ada catatan ditambahkan.' }}</div>
                </div>

                <div class="small fc-muted">
                    <i class="bi bi-calendar3 me-1"></i>Dirender pada {{ $hasilTerbaru->created_at?->format('d M Y, H:i') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- GALERI LOOKBOOK RIWAYAT TRY-ON --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 fc-animate">
    <div>
        <h2 class="h5 fw-bold mb-0">Lookbook Riwayat Try-On {{ $penggunaAktif->role === 'admin' ? '(Semua Pengguna)' : 'Anda' }}</h2>
        <p class="small fc-muted mb-0">Klik <strong>Before–After</strong> untuk membandingkan hasil secara interaktif.</p>
    </div>

    <div class="d-flex align-items-center gap-2">
        @if (count($sesiList) > 0)
            <div class="input-group input-group-sm" style="width: 220px;">
                <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search fc-muted"></i></span>
                <input type="text" class="form-control border-start-0" placeholder="Cari riwayat..."
                       data-live-search=".lookbook-item" data-live-empty="lookbookEmptySearch">
            </div>
        @endif
        <span class="badge rounded-pill px-3 py-2 border" style="background: var(--fc-surface); color: var(--fc-ink);">{{ count($sesiList) }} Sesi</span>
    </div>
</div>

@if (count($sesiList) === 0)
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-images fs-1 fc-muted d-block mb-2"></i>
            <h6 class="fw-bold mb-1">Belum Ada Riwayat Try-On</h6>
            <p class="small fc-muted mb-0">Pilih Atasan atau Bawahan di Studio atas lalu klik Render untuk melihat hasil pertama Anda di sini.</p>
        </div>
    </div>
@else
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @foreach ($sesiList as $sesi)
            @php
                $beforeUrl = ($sesi->foto_kamera && str_contains($sesi->foto_kamera, '/')) ? asset('storage/' . $sesi->foto_kamera) : '';
                $afterUrl = ($sesi->hasil_ai && str_contains($sesi->hasil_ai, '/')) ? asset('storage/' . $sesi->hasil_ai) : '';
                $itemSummary = !empty($sesi->daftar_item) && is_array($sesi->daftar_item)
                    ? collect($sesi->daftar_item)->pluck('nama')->filter()->implode(' + ')
                    : ($sesi->pakaian?->nama_baju ?? 'Outfit Try-On');
            @endphp
            <div class="col lookbook-item" data-search-text="{{ $itemSummary }} {{ $sesi->pengguna?->nama }} {{ $sesi->catatan_kecocokan }}">
                <div class="card h-100 fc-card-hover overflow-hidden">
                    <div class="fc-media-frame">
                        @if ($afterUrl)
                            <img src="{{ $afterUrl }}" alt="{{ $itemSummary }}" style="cursor: zoom-in;"
                                 data-zoom-img="{{ $afterUrl }}" data-zoom-title="{{ $itemSummary }}">
                        @elseif ($beforeUrl)
                            <img src="{{ $beforeUrl }}" alt="{{ $itemSummary }}">
                        @else
                            <div class="h-100 d-flex align-items-center justify-content-center fc-muted small">Tidak ada gambar</div>
                        @endif

                        @if ($beforeUrl && $afterUrl)
                            <button type="button" class="fc-media-overlay-btn"
                                    data-open-ba
                                    data-before="{{ $beforeUrl }}"
                                    data-after="{{ $afterUrl }}"
                                    data-title="{{ $itemSummary }}"
                                    data-sub="{{ ($sesi->pengguna?->nama ?? '') . ' • ' . ($sesi->created_at?->format('d M Y, H:i') ?? '') }}">
                                <i class="bi bi-layout-split me-1"></i>Before–After
                            </button>
                        @endif
                    </div>

                    <div class="card-body d-flex flex-column p-3">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            @if (!empty($sesi->daftar_item) && is_array($sesi->daftar_item))
                                @foreach ($sesi->daftar_item as $it)
                                    <span class="badge rounded-pill" style="background: var(--fc-accent-soft); color: var(--fc-accent); font-size: 0.7rem;">
                                        {{ $it['label'] ?? $it['slot'] ?? 'Item' }}: {{ $it['nama'] ?? '-' }}
                                    </span>
                                @endforeach
                            @else
                                <span class="badge rounded-pill" style="background: var(--fc-accent-soft); color: var(--fc-accent); font-size: 0.7rem;">
                                    {{ $sesi->pakaian?->nama_baju ?? 'Outfit' }}
                                </span>
                            @endif
                        </div>

                        <div class="small fc-muted mb-2">
                            @if ($sesi->pengguna)
                                <a href="/pengguna/{{ $sesi->pengguna->id }}" class="fw-semibold text-decoration-none">{{ $sesi->pengguna->nama }}</a>
                                &middot;
                            @endif
                            {{ $sesi->created_at?->format('d M Y, H:i') }}
                        </div>

                        <p class="small fc-muted mb-3 flex-grow-1">
                            {{ $sesi->catatan_kecocokan ?: 'Tidak ada catatan.' }}
                        </p>

                        <div class="d-flex gap-2 pt-2 border-top">
                            @if ($afterUrl)
                                <a href="{{ $afterUrl }}" download class="btn btn-sm btn-fc-soft flex-grow-1">
                                    <i class="bi bi-download me-1"></i>Unduh
                                </a>
                            @endif
                            @if ($beforeUrl && $afterUrl)
                                <button type="button" class="btn btn-sm btn-fc-primary px-3"
                                        data-open-ba
                                        data-before="{{ $beforeUrl }}"
                                        data-after="{{ $afterUrl }}"
                                        data-title="{{ $itemSummary }}"
                                        data-sub="{{ ($sesi->pengguna?->nama ?? '') . ' • ' . ($sesi->created_at?->format('d M Y, H:i') ?? '') }}">
                                    <i class="bi bi-sliders2-vertical"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div id="lookbookEmptySearch" class="card d-none mt-3">
        <div class="card-body text-center py-4 fc-muted small">
            Tidak ada riwayat yang cocok dengan pencarian Anda.
        </div>
    </div>
@endif

<canvas id="canvasTangkap" class="d-none"></canvas>
@endsection

@section('scripts')
<script>
    const formTryOn = document.getElementById('formTryOn');
    const inputModeTubuh = document.getElementById('inputModeTubuh');
    const inputFotoKamera = document.getElementById('inputFotoKamera');
    const wrapSimpanProfil = document.getElementById('wrapSimpanProfil');
    const punyaFotoProfil = @json($punyaFotoProfil);

    const slotNames = {
        upper_body: 'Atasan',
        lower_body: 'Bawahan',
    };

    // --- 1. TAB SUMBER FOTO TUBUH ---
    document.getElementById('tabTubuhProfil').addEventListener('shown.bs.tab', () => {
        inputModeTubuh.value = 'profil';
        wrapSimpanProfil.classList.add('d-none');
    });
    document.getElementById('tabTubuhKamera').addEventListener('shown.bs.tab', () => {
        inputModeTubuh.value = 'kamera';
        wrapSimpanProfil.classList.remove('d-none');
    });
    document.getElementById('tabTubuhUpload').addEventListener('shown.bs.tab', () => {
        inputModeTubuh.value = 'upload';
        wrapSimpanProfil.classList.remove('d-none');
    });

    // Preview Upload Foto Tubuh Lain
    const inputTubuhUpload = document.getElementById('inputTubuhUpload');
    const previewTubuhWrap = document.getElementById('previewTubuhWrap');
    const previewTubuhImg = document.getElementById('previewTubuhImg');
    inputTubuhUpload.addEventListener('change', () => {
        if (inputTubuhUpload.files && inputTubuhUpload.files[0]) {
            previewTubuhImg.src = URL.createObjectURL(inputTubuhUpload.files[0]);
            previewTubuhWrap.classList.remove('d-none');
        }
    });

    // --- 2. KAMERA LIVE (CERMIN + PANDUAN + TIMER 3 DETIK) ---
    const video = document.getElementById('videoKamera');
    const infoKamera = document.getElementById('infoKamera');
    const panduanBadan = document.getElementById('panduanBadan');
    const togglePanduan = document.getElementById('togglePanduan');
    const countdownOverlay = document.getElementById('countdownOverlay');
    const btnMulai = document.getElementById('btnMulaiKamera');
    const btnMatikan = document.getElementById('btnMatikanKamera');
    const btnJepret = document.getElementById('btnJepretKamera');
    const btnTimer = document.getElementById('btnTimerKamera');
    const previewKameraWrap = document.getElementById('previewKameraWrap');
    const previewKameraImg = document.getElementById('previewKameraImg');
    let streamAktif = null;
    let sedangCountdown = false;

    togglePanduan.addEventListener('change', () => {
        if (streamAktif) panduanBadan.classList.toggle('d-none', !togglePanduan.checked);
    });

    btnMulai.addEventListener('click', async () => {
        try {
            streamAktif = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 960 }, height: { ideal: 1280 } },
                audio: false,
            });
            video.srcObject = streamAktif;
            await video.play();
            infoKamera.classList.add('d-none');
            panduanBadan.classList.toggle('d-none', !togglePanduan.checked);
            btnMulai.disabled = true;
            btnMatikan.disabled = false;
            btnJepret.disabled = false;
            btnTimer.disabled = false;
        } catch (err) {
            alert('Kamera tidak dapat diakses. Pastikan izin kamera aktif di browser.');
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
        btnJepret.disabled = true;
        btnTimer.disabled = true;
    }
    btnMatikan.addEventListener('click', matikanKamera);
    window.addEventListener('beforeunload', matikanKamera);

    function tangkapFrameKamera() {
        if (!streamAktif || video.readyState < 2) return;
        const vw = video.videoWidth || 720;
        const vh = video.videoHeight || 960;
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

        const dataUrl = c.toDataURL('image/jpeg', 0.92);
        inputFotoKamera.value = dataUrl;
        previewKameraImg.src = dataUrl;
        previewKameraWrap.classList.remove('d-none');
    }

    btnJepret.addEventListener('click', () => {
        if (!sedangCountdown) tangkapFrameKamera();
    });

    btnTimer.addEventListener('click', () => {
        if (sedangCountdown || !streamAktif) return;
        sedangCountdown = true;
        btnJepret.disabled = true;
        btnTimer.disabled = true;

        let detik = 3;
        countdownOverlay.textContent = String(detik);
        countdownOverlay.classList.remove('d-none');

        const iv = setInterval(() => {
            detik--;
            if (detik > 0) {
                countdownOverlay.textContent = String(detik);
            } else {
                clearInterval(iv);
                countdownOverlay.classList.add('d-none');
                sedangCountdown = false;
                if (streamAktif) {
                    tangkapFrameKamera();
                    btnJepret.disabled = false;
                    btnTimer.disabled = false;
                }
            }
        }, 1000);
    });

    // --- 3. OUTFIT BUILDER (ATASAN & BAWAHAN + QUICK-PICK KATALOG) ---
    const badgeJumlahItem = document.getElementById('badgeJumlahItem');
    const teksRingkasanOutfit = document.getElementById('teksRingkasanOutfit');

    function getActiveSlots() {
        return ['upper_body', 'lower_body'];
    }

    function syncQuickChips(slot, activeId) {
        document.querySelectorAll(`[data-quick-slot="${slot}"]`).forEach((chip) => {
            chip.classList.toggle('active', activeId !== '' && chip.getAttribute('data-quick-id') === String(activeId));
        });
    }

    function updateOutfitSummary() {
        const active = getActiveSlots();
        const chosen = [];

        active.forEach((slot) => {
            const fileEl = document.getElementById(`uploadSlot_${slot}`);
            const selEl = document.getElementById(`katalogSlot_${slot}`);
            const cardEl = document.getElementById(`cardSlot_${slot}`);
            const clearEl = document.getElementById(`clearSlot_${slot}`);
            const iconEl = document.getElementById(`iconSlot_${slot}`);
            const thumbEl = document.getElementById(`thumbSlot_${slot}`);

            const hasFile = fileEl && fileEl.files && fileEl.files.length > 0;
            const hasKatalog = selEl && selEl.value !== '';
            const filled = hasFile || hasKatalog;

            cardEl.classList.toggle('slot-filled', filled);
            clearEl.classList.toggle('d-none', !filled);
            if (iconEl && thumbEl) {
                iconEl.classList.toggle('d-none', filled);
                thumbEl.classList.toggle('d-none', !filled);
            }
            syncQuickChips(slot, hasKatalog ? selEl.value : '');

            if (filled) {
                const label = slotNames[slot] || slot;
                let itemName = '';
                if (hasFile) {
                    itemName = fileEl.files[0].name;
                } else {
                    const opt = selEl.options[selEl.selectedIndex];
                    itemName = opt ? (opt.getAttribute('data-nama') || opt.textContent.trim()) : '';
                }
                chosen.push(`${label} (${itemName})`);
            }
        });

        badgeJumlahItem.textContent = `${chosen.length} item`;
        badgeJumlahItem.className = chosen.length > 0 ? 'badge rounded-pill text-bg-success' : 'badge rounded-pill text-bg-secondary';

        if (chosen.length === 0) {
            teksRingkasanOutfit.textContent = 'Belum ada item dipilih. Unggah atau pilih Atasan / Bawahan di atas.';
        } else {
            const estMin = chosen.length * 18;
            const estMax = chosen.length * 32;
            teksRingkasanOutfit.textContent = `${chosen.join(' + ')} • Estimasi render AI: ~${estMin}–${estMax} detik.`;
        }
    }

    // Upload File per Slot
    document.querySelectorAll('.input-slot-upload').forEach((inputEl) => {
        const slot = inputEl.getAttribute('data-slot');
        const selEl = document.getElementById(`katalogSlot_${slot}`);
        const thumbEl = document.getElementById(`thumbSlot_${slot}`);
        const dropLabel = document.getElementById(`dropLabel_${slot}`);

        inputEl.addEventListener('change', () => {
            if (inputEl.files && inputEl.files[0]) {
                selEl.value = '';
                thumbEl.src = URL.createObjectURL(inputEl.files[0]);
                if (dropLabel) dropLabel.textContent = inputEl.files[0].name;
            } else if (!selEl.value) {
                if (dropLabel) dropLabel.innerHTML = `<i class="bi bi-cloud-upload me-1" style="color: var(--fc-accent);"></i>Unggah Foto ${slotNames[slot]}`;
            }
            updateOutfitSummary();
        });
    });

    // Quick-Pick Chip Katalog -> Sinkron ke Select
    document.querySelectorAll('[data-quick-slot]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const slot = chip.getAttribute('data-quick-slot');
            const id = chip.getAttribute('data-quick-id');
            const selEl = document.getElementById(`katalogSlot_${slot}`);
            if (!selEl) return;
            selEl.value = selEl.value === id ? '' : id;
            selEl.dispatchEvent(new Event('change'));
        });
    });

    // Select Katalog per Slot
    document.querySelectorAll('.select-slot-katalog').forEach((selEl) => {
        const slot = selEl.getAttribute('data-slot');
        const inputEl = document.getElementById(`uploadSlot_${slot}`);
        const thumbEl = document.getElementById(`thumbSlot_${slot}`);
        const dropLabel = document.getElementById(`dropLabel_${slot}`);

        selEl.addEventListener('change', () => {
            const opt = selEl.options[selEl.selectedIndex];
            const url = opt ? opt.getAttribute('data-gambar') : '';
            if (selEl.value && url) {
                inputEl.value = '';
                thumbEl.src = url;
                if (dropLabel) dropLabel.innerHTML = `<i class="bi bi-cloud-upload me-1" style="color: var(--fc-accent);"></i>Unggah Foto ${slotNames[slot]}`;
            } else if (selEl.value && !url) {
                alert('Item katalog ini belum memiliki file gambar di storage.');
                selEl.value = '';
            }
            updateOutfitSummary();
        });

        if (selEl.value) selEl.dispatchEvent(new Event('change'));
    });

    // Tombol Hapus Pilihan Slot
    document.querySelectorAll('.btn-clear-slot').forEach((btn) => {
        btn.addEventListener('click', () => {
            const slot = btn.getAttribute('data-slot');
            document.getElementById(`uploadSlot_${slot}`).value = '';
            document.getElementById(`katalogSlot_${slot}`).value = '';
            const dropLabel = document.getElementById(`dropLabel_${slot}`);
            if (dropLabel) dropLabel.innerHTML = `<i class="bi bi-cloud-upload me-1" style="color: var(--fc-accent);"></i>Unggah Foto ${slotNames[slot]}`;
            updateOutfitSummary();
        });
    });

    // --- 4. VALIDASI & SUBMIT RENDER + ANIMASI PROGRESS ---
    const btnRenderOutfit = document.getElementById('btnRenderOutfit');
    const loadingAiBox = document.getElementById('loadingAiBox');
    const teksLoadingAi = document.getElementById('teksLoadingAi');
    const stepLoadingAi = document.getElementById('stepLoadingAi');
    const timerLoadingAi = document.getElementById('timerLoadingAi');

    btnRenderOutfit.addEventListener('click', () => {
        const active = getActiveSlots();
        const filledCount = active.filter((slot) => {
            const f = document.getElementById(`uploadSlot_${slot}`);
            const s = document.getElementById(`katalogSlot_${slot}`);
            return (f && f.files && f.files.length > 0) || (s && s.value !== '');
        }).length;

        if (filledCount === 0) {
            alert('Pilih atau unggah minimal 1 item outfit (Atasan atau Bawahan) terlebih dahulu.');
            return;
        }

        const modeTubuh = inputModeTubuh.value;
        if (modeTubuh === 'profil' && !punyaFotoProfil) {
            alert('Foto badan profil Anda belum diatur. Silakan unggah di menu Profil atau gunakan tab Kamera / Upload.');
            return;
        }
        if (modeTubuh === 'kamera') {
            if (!inputFotoKamera.value) {
                if (streamAktif && video.readyState >= 2) {
                    tangkapFrameKamera();
                } else {
                    alert('Nyalakan kamera dan klik "Ambil Foto" terlebih dahulu.');
                    return;
                }
            }
        }
        if (modeTubuh === 'upload' && (!inputTubuhUpload.files || inputTubuhUpload.files.length === 0)) {
            alert('Pilih file foto badan pada tab "Upload" terlebih dahulu.');
            return;
        }

        btnRenderOutfit.disabled = true;
        teksLoadingAi.textContent = `Merender ${filledCount} item outfit pada foto Anda...`;
        loadingAiBox.classList.remove('d-none');

        const messages = [
            'Mengunggah foto badan & pakaian ke GPU Colab...',
            'Mendeteksi siluet & pose tubuh secara otomatis...',
            'Menyesuaikan lipatan kain & pencahayaan CatVTON...',
            'Menyelesaikan detail akhir & menyimpan hasil...',
        ];
        let elapsed = 0;
        setInterval(() => {
            elapsed++;
            const mins = String(Math.floor(elapsed / 60)).padStart(2, '0');
            const secs = String(elapsed % 60).padStart(2, '0');
            timerLoadingAi.textContent = `${mins}:${secs}`;
            stepLoadingAi.textContent = messages[Math.min(messages.length - 1, Math.floor(elapsed / 8))];
        }, 1000);

        formTryOn.submit();
    });

    updateOutfitSummary();
</script>
@endsection
