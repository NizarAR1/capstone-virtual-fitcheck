@extends('layouts.app')

@section('title', 'Studio Full-Outfit AI — Virtual FitCheck')

@section('content')
@php
    $punyaFotoProfil = !empty($penggunaAktif->foto_tubuh) && str_contains($penggunaAktif->foto_tubuh, '/');
    $defaultModeTubuh = old('mode_tubuh', $punyaFotoProfil ? 'profil' : 'upload');
    $defaultModePakaian = old('mode_pakaian', 'pisah');

    $slotDefs = [
        'upper_body' => ['title' => 'Atasan', 'sub' => 'Kaos, Kemeja, Hoodie, Jaket', 'engine' => 'CatVTON', 'badge' => 'success', 'placeholder' => 'Contoh: Hoodie Krem Oversize'],
        'lower_body' => ['title' => 'Bawahan', 'sub' => 'Celana Panjang, Pendek, Rok', 'engine' => 'CatVTON', 'badge' => 'success', 'placeholder' => 'Contoh: Celana Cargo Hitam'],
        'dresses'    => ['title' => 'Terusan / Dress', 'sub' => 'Dress, Gamis, Jumpsuit', 'engine' => 'CatVTON', 'badge' => 'success', 'placeholder' => 'Contoh: Dress Casual Navy'],
        'shoes'      => ['title' => 'Sepatu', 'sub' => 'Sneakers, Boots, Pantofel, Sandal', 'engine' => 'IP-Adapter', 'badge' => 'primary', 'placeholder' => 'Contoh: Sneakers Putih'],
        'hat'        => ['title' => 'Topi / Headwear', 'sub' => 'Baseball Cap, Beanie, Bucket Hat', 'engine' => 'IP-Adapter', 'badge' => 'primary', 'placeholder' => 'Contoh: Topi Baseball Hitam'],
        'glasses'    => ['title' => 'Kacamata', 'sub' => 'Sunglasses / Kacamata Gaya', 'engine' => 'IP-Adapter', 'badge' => 'primary', 'placeholder' => 'Contoh: Kacamata Hitam Aviator'],
        'accessory'  => ['title' => 'Tas / Aksesoris Lain', 'sub' => 'Tas Selempang, Tote Bag, Syal', 'engine' => 'IP-Adapter', 'badge' => 'primary', 'placeholder' => 'Contoh: Tas Selempang Kulit'],
    ];
@endphp

<style>
    .btn-teal { background-color: #0F766E; border-color: #0F766E; color: #fff; }
    .btn-teal:hover, .btn-teal:focus { background-color: #0d645d; border-color: #0d645d; color: #fff; }
    .nav-pills .nav-link.active { background-color: #0F766E; }
    .nav-pills .nav-link { color: #0F766E; border: 1px solid rgba(15, 118, 110, 0.25); }
    .kamera-stage {
        position: relative;
        background: #111827;
        border-radius: 0.75rem;
        overflow: hidden;
        width: 100%;
        max-width: 380px;
        aspect-ratio: 3 / 4;
        max-height: 430px;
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
        font-size: 4.5rem;
        font-weight: 800;
        color: #fff;
        z-index: 10;
    }
    .slot-card {
        border: 1px solid #dee2e6;
        border-radius: 0.65rem;
        transition: border-color 0.2s, box-shadow 0.2s;
        background: #fff;
    }
    .slot-card.slot-filled {
        border-color: #0F766E;
        box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.14);
        background: #f0fdfa;
    }
    .slot-thumb {
        width: 56px;
        height: 56px;
        object-fit: contain;
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 0.45rem;
        padding: 2px;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color: #0F766E;">Studio Full-Outfit AI (Multi-Item)</h4>
        <div class="small text-muted">
            Halo <strong>{{ $penggunaAktif->nama }}</strong> — gabungkan baju, celana, sepatu, topi, kacamata &amp; aksesoris sekaligus pada foto badan Anda.
        </div>
    </div>
    @if (!empty($vtonGradioUrl))
        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">
            Server AI Colab: {{ parse_url($vtonGradioUrl, PHP_URL_HOST) ?: $vtonGradioUrl }}
        </span>
    @else
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
            VTON_GRADIO_URL belum diatur di .env
        </span>
    @endif
</div>

@if (empty($vtonGradioUrl))
    <div class="alert alert-warning small">
        <strong>Server AI Colab belum terhubung:</strong>
        Jalankan <code>colab_vton_server.ipynb</code> versi terbaru di Google Colab (GPU T4), salin link <code>https://xxxx.gradio.live</code> ke <code>.env</code> (<code>VTON_GRADIO_URL=...</code>), lalu jalankan <code>php artisan config:clear</code>.
    </div>
@endif

<form method="POST" action="/sesi-coba" enctype="multipart/form-data" id="formTryOn">
    @csrf
    <input type="hidden" name="mode_tubuh" id="inputModeTubuh" value="{{ $defaultModeTubuh }}">
    <input type="hidden" name="mode_pakaian" id="inputModePakaian" value="{{ $defaultModePakaian }}">
    <input type="hidden" name="foto_kamera_base64" id="inputFotoKamera">

    <div class="row g-4 mb-4">
        {{-- KOLOM KIRI: FOTO BADAN AKTIF (DEFAULT DARI PROFIL USER) --}}
        <div class="col-lg-5">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span>1. Foto Badan Anda</span>
                    <a href="/profil" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.78rem;">Ganti Foto Profil</a>
                </div>
                <div class="card-body">
                    <ul class="nav nav-pills nav-fill gap-1 mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link btn-sm py-1 px-2 fw-semibold {{ $defaultModeTubuh === 'profil' ? 'active' : '' }}"
                                    id="tabTubuhProfil" data-bs-toggle="pill" data-bs-target="#paneTubuhProfil" type="button" role="tab">
                                Foto Profil
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link btn-sm py-1 px-2 fw-semibold {{ $defaultModeTubuh === 'kamera' ? 'active' : '' }}"
                                    id="tabTubuhKamera" data-bs-toggle="pill" data-bs-target="#paneTubuhKamera" type="button" role="tab">
                                Kamera Live
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link btn-sm py-1 px-2 fw-semibold {{ $defaultModeTubuh === 'upload' ? 'active' : '' }}"
                                    id="tabTubuhUpload" data-bs-toggle="pill" data-bs-target="#paneTubuhUpload" type="button" role="tab">
                                Upload Lain
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- TAB 1: FOTO PROFIL UTAMA --}}
                        <div class="tab-pane fade {{ $defaultModeTubuh === 'profil' ? 'show active' : '' }}" id="paneTubuhProfil" role="tabpanel">
                            @if ($punyaFotoProfil)
                                <div class="text-center mb-2">
                                    <div class="border rounded bg-light p-2 d-inline-block">
                                        <img src="{{ asset('storage/' . $penggunaAktif->foto_tubuh) }}" alt="Foto Profil {{ $penggunaAktif->nama }}"
                                             class="img-fluid rounded" style="max-height: 410px; object-fit: contain;">
                                    </div>
                                </div>
                                <div class="alert alert-success py-2 px-3 small mb-0 text-center">
                                    Foto badan profil siap dipakai! Langsung pilih item outfit di kanan lalu klik <strong>Render</strong>.
                                </div>
                            @else
                                <div class="alert alert-warning small">
                                    Anda belum memiliki foto badan di profil. Unggah sekali di halaman <a href="/profil" class="alert-link">Profil</a> atau pakai tab <strong>Kamera Live / Upload Lain</strong>.
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: KAMERA LIVE (CERMIN + PANDUAN + TIMER) --}}
                        <div class="tab-pane fade {{ $defaultModeTubuh === 'kamera' ? 'show active' : '' }}" id="paneTubuhKamera" role="tabpanel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex gap-2">
                                    <button type="button" id="btnMulaiKamera" class="btn btn-sm btn-teal">Nyalakan</button>
                                    <button type="button" id="btnMatikanKamera" class="btn btn-sm btn-outline-danger" disabled>Matikan</button>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="togglePanduan" checked>
                                    <label class="form-check-label small text-muted" for="togglePanduan">Panduan</label>
                                </div>
                            </div>

                            <div class="kamera-stage mb-2">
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
                                    Klik <strong>Nyalakan</strong> lalu jepret foto badan Anda.
                                </div>
                            </div>

                            <div class="d-flex gap-2 mb-2">
                                <button type="button" id="btnJepretKamera" class="btn btn-sm btn-success flex-grow-1 fw-semibold" disabled>Ambil Foto Sekarang</button>
                                <button type="button" id="btnTimerKamera" class="btn btn-sm btn-outline-success fw-semibold" disabled>Timer 3s</button>
                            </div>

                            <div id="previewKameraWrap" class="text-center d-none mb-2">
                                <div class="small text-success fw-semibold mb-1">Hasil jepretan kamera siap dipakai:</div>
                                <img id="previewKameraImg" alt="Hasil Jepretan" class="img-fluid rounded border" style="max-height: 180px;">
                            </div>
                        </div>

                        {{-- TAB 3: UPLOAD FOTO LAIN --}}
                        <div class="tab-pane fade {{ $defaultModeTubuh === 'upload' ? 'show active' : '' }}" id="paneTubuhUpload" role="tabpanel">
                            <div class="mb-2">
                                <input type="file" name="foto_tubuh_upload" id="inputTubuhUpload" class="form-control form-control-sm" accept="image/*">
                                <div class="form-text">Gunakan foto seluruh badan menghadap depan (kepala sampai kaki) agar semua slot outfit optimal.</div>
                            </div>
                            <div id="previewTubuhWrap" class="text-center d-none mb-2">
                                <div class="border rounded bg-light p-2 d-inline-block">
                                    <img id="previewTubuhImg" alt="Pratinjau Foto Tubuh" class="img-fluid rounded" style="max-height: 300px;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="wrapSimpanProfil" class="form-check mt-3 {{ $defaultModeTubuh === 'profil' ? 'd-none' : '' }}">
                        <input class="form-check-input" type="checkbox" name="simpan_ke_profil" value="1" id="checkSimpanProfil">
                        <label class="form-check-label small text-muted" for="checkSimpanProfil">
                            Simpan foto baru ini sebagai Foto Profil utama saya
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: MULTI-ITEM OUTFIT BUILDER (GABUNGKAN BANYAK ITEM) --}}
        <div class="col-lg-7">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>2. Pilih &amp; Gabungkan Item Outfit</span>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Mode pakaian utama">
                        <input type="radio" class="btn-check" name="mode_pakaian_ui" id="modePisah" value="pisah" {{ $defaultModePakaian !== 'terusan' ? 'checked' : '' }}>
                        <label class="btn btn-outline-success" for="modePisah">Atasan + Bawahan</label>

                        <input type="radio" class="btn-check" name="mode_pakaian_ui" id="modeTerusan" value="terusan" {{ $defaultModePakaian === 'terusan' ? 'checked' : '' }}>
                        <label class="btn btn-outline-success" for="modeTerusan">Terusan / Dress</label>
                    </div>
                </div>

                <div class="card-body d-flex flex-column">
                    <div class="small text-muted mb-3">
                        Anda bisa mengisi <strong>1 item saja</strong> atau <strong>menggabungkan banyak item sekaligus</strong> (misalnya: Hoodie + Celana + Sepatu + Topi + Kacamata) dalam satu kali render AI.
                    </div>

                    <div class="row g-2 mb-3">
                        @foreach ($slotDefs as $slotKey => $meta)
                            @php
                                $isDressSlot = $slotKey === 'dresses';
                                $isSplitSlot = in_array($slotKey, ['upper_body', 'lower_body'], true);
                                $hiddenClass = ($isDressSlot && $defaultModePakaian !== 'terusan') || ($isSplitSlot && $defaultModePakaian === 'terusan')
                                    ? 'd-none'
                                    : '';

                                // Urutkan item katalog yang jenisnya cocok di paling atas
                                $katalogCocok = $pakaianList->filter(fn ($p) => ($p->jenis_item ?? 'upper_body') === $slotKey);
                                $katalogLain = $pakaianList->filter(fn ($p) => ($p->jenis_item ?? 'upper_body') !== $slotKey);
                            @endphp

                            <div class="col-md-6 slot-wrapper {{ $hiddenClass }}" data-slot="{{ $slotKey }}" data-group="{{ $isDressSlot ? 'terusan' : ($isSplitSlot ? 'pisah' : 'semua') }}">
                                <div class="slot-card p-2 h-100 d-flex flex-column" id="cardSlot_{{ $slotKey }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <div class="fw-bold small d-flex align-items-center gap-1">
                                                <span>{{ $meta['title'] }}</span>
                                                <span class="badge bg-{{ $meta['badge'] }}-subtle text-{{ $meta['badge'] }}-emphasis border" style="font-size: 0.65rem;">{{ $meta['engine'] }}</span>
                                            </div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $meta['sub'] }}</div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <img id="thumbSlot_{{ $slotKey }}" class="slot-thumb d-none" alt="Preview {{ $meta['title'] }}">
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 d-none btn-clear-slot"
                                                    data-slot="{{ $slotKey }}" id="clearSlot_{{ $slotKey }}" title="Hapus item ini">&times;</button>
                                        </div>
                                    </div>

                                    <div class="mb-1">
                                        <input type="file"
                                               name="items[{{ $slotKey }}][upload]"
                                               id="uploadSlot_{{ $slotKey }}"
                                               class="form-control form-control-sm input-slot-upload"
                                               data-slot="{{ $slotKey }}"
                                               accept="image/*">
                                    </div>

                                    <div class="mb-1">
                                        <select name="items[{{ $slotKey }}][pakaian_id]"
                                                id="katalogSlot_{{ $slotKey }}"
                                                class="form-select form-select-sm select-slot-katalog"
                                                data-slot="{{ $slotKey }}">
                                            <option value="">-- Atau pilih dari katalog --</option>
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
                                           style="font-size: 0.76rem;"
                                           placeholder="Nama item (opsional): {{ $meta['placeholder'] }}"
                                           value="{{ old("items.{$slotKey}.nama") }}">

                                    @if ($slotKey === 'accessory')
                                        <input type="text"
                                               name="deskripsi_aksesoris"
                                               class="form-control form-control-sm mt-1"
                                               style="font-size: 0.76rem;"
                                               placeholder="Jenis aksesoris (mis: tas selempang hitam / syal)"
                                               value="{{ old('deskripsi_aksesoris') }}">
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- RINGKASAN OUTFIT + CATATAN + SUBMIT --}}
                    <div class="mt-auto">
                        <div class="border rounded p-2 bg-light mb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-dark">Ringkasan Outfit Dipilih:</span>
                                <span id="badgeJumlahItem" class="badge text-bg-secondary">0 item</span>
                            </div>
                            <div id="teksRingkasanOutfit" class="small text-muted mt-1">
                                Belum ada item dipilih. Unggah atau pilih minimal 1 item di atas.
                            </div>
                        </div>

                        <div class="mb-3">
                            <input type="text" name="catatan_kecocokan" class="form-control form-control-sm"
                                   placeholder="Catatan outfit (opsional), mis: Outfit kuliah kasual" value="{{ old('catatan_kecocokan') }}">
                        </div>

                        <button type="button" id="btnRenderOutfit" class="btn btn-success w-100 py-2 fw-bold">
                            Render Gabungan Outfit AI
                        </button>

                        <div id="loadingAiBox" class="d-none alert alert-info mt-3 mb-0 text-center py-2 small">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            <strong id="teksLoadingAi">AI sedang memproses gabungan outfit pada foto badan Anda...</strong>
                            <div class="text-muted mt-1" style="font-size: 0.78rem;">Setiap item diproses berantai di GPU T4 Colab (~20–30 detik per item). Mohon jangan tutup halaman.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- HASIL RENDER AI TERBARU --}}
@if ($hasilTerbaru && $hasilTerbaru->hasil_ai && str_contains($hasilTerbaru->hasil_ai, '/'))
<div class="card shadow-sm border-success mb-4">
    <div class="card-header bg-success text-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>
            Hasil Render Outfit Terbaru
            @if (!empty($hasilTerbaru->daftar_item))
                ({{ count($hasilTerbaru->daftar_item) }} Item Digabungkan)
            @else
                — {{ $hasilTerbaru->pakaian?->nama_baju ?? 'Pakaian' }}
            @endif
        </span>
        <a href="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" download class="btn btn-sm btn-light fw-semibold">
            Unduh Hasil
        </a>
    </div>
    <div class="card-body">
        <div class="row g-3 text-center align-items-center">
            <div class="col-md-4">
                <div class="small text-muted mb-1">Foto Badan Awal</div>
                @if ($hasilTerbaru->foto_kamera && str_contains($hasilTerbaru->foto_kamera, '/'))
                    <img src="{{ asset('storage/' . $hasilTerbaru->foto_kamera) }}" alt="Foto Awal" class="img-fluid rounded border" style="max-height: 340px;">
                @else
                    <span class="text-muted small">{{ $hasilTerbaru->foto_kamera ?? '-' }}</span>
                @endif
            </div>
            <div class="col-md-4">
                <div class="small text-muted mb-2">Item Outfit yang Dipasang</div>
                @if (!empty($hasilTerbaru->daftar_item) && is_array($hasilTerbaru->daftar_item))
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @foreach ($hasilTerbaru->daftar_item as $it)
                            <div class="border rounded p-1 bg-light text-center" style="width: 108px;">
                                <div class="badge bg-secondary-subtle text-secondary-emphasis mb-1" style="font-size: 0.66rem;">{{ $it['label'] ?? $it['slot'] ?? 'Item' }}</div>
                                @if (!empty($it['gambar']) && str_contains($it['gambar'], '/'))
                                    <img src="{{ asset('storage/' . $it['gambar']) }}" alt="{{ $it['nama'] ?? 'Item' }}" class="img-fluid rounded d-block mx-auto mb-1" style="height: 80px; object-fit: contain;">
                                @endif
                                <div class="text-truncate" style="font-size: 0.72rem;" title="{{ $it['nama'] ?? '' }}">{{ $it['nama'] ?? '-' }}</div>
                            </div>
                        @endforeach
                    </div>
                @elseif ($hasilTerbaru->pakaian?->gambar_baju && str_contains($hasilTerbaru->pakaian->gambar_baju, '/'))
                    <img src="{{ asset('storage/' . $hasilTerbaru->pakaian->gambar_baju) }}" alt="Gambar Baju" class="img-fluid rounded border bg-light p-1" style="max-height: 260px;">
                @endif
            </div>
            <div class="col-md-4">
                <div class="small fw-bold text-success mb-1">Hasil Render AI</div>
                <a href="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" target="_blank">
                    <img src="{{ asset('storage/' . $hasilTerbaru->hasil_ai) }}" alt="Hasil Render AI" class="img-fluid rounded border border-success border-2" style="max-height: 370px;">
                </a>
            </div>
        </div>
    </div>
</div>
@endif

{{-- RIWAYAT SESI --}}
<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
        <span>Riwayat Virtual Try-On {{ $penggunaAktif->role === 'admin' ? '(Semua Pengguna)' : 'Anda' }}</span>
        <span class="badge text-bg-light border fw-normal">{{ count($sesiList) }} Sesi</span>
    </div>
    <div class="card-body">
        @if (count($sesiList) === 0)
            <p class="text-muted mb-0">Belum ada riwayat percobaan outfit.</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Pengguna</th>
                            <th>Item Outfit</th>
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
                                    @if (!empty($sesi->daftar_item) && is_array($sesi->daftar_item))
                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                            @foreach ($sesi->daftar_item as $it)
                                                <span class="badge bg-info-subtle text-info-emphasis border">
                                                    {{ $it['label'] ?? $it['slot'] ?? 'Item' }}: {{ $it['nama'] ?? '-' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="fw-semibold">{{ $sesi->pakaian?->nama_baju ?? '-' }}</div>
                                    @endif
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
    const inputModeTubuh = document.getElementById('inputModeTubuh');
    const inputModePakaian = document.getElementById('inputModePakaian');
    const inputFotoKamera = document.getElementById('inputFotoKamera');
    const wrapSimpanProfil = document.getElementById('wrapSimpanProfil');
    const punyaFotoProfil = @json($punyaFotoProfil);

    const slotNames = {
        upper_body: 'Atasan',
        lower_body: 'Bawahan',
        dresses: 'Terusan',
        shoes: 'Sepatu',
        hat: 'Topi',
        glasses: 'Kacamata',
        accessory: 'Tas/Aksesoris',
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
            alert('Kamera tidak bisa dibuka. Pastikan izin kamera aktif di browser.');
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

    // --- 3. MULTI-ITEM OUTFIT BUILDER ---
    const slotWrappers = document.querySelectorAll('.slot-wrapper');
    const badgeJumlahItem = document.getElementById('badgeJumlahItem');
    const teksRingkasanOutfit = document.getElementById('teksRingkasanOutfit');

    function getActiveSlots() {
        return inputModePakaian.value === 'terusan'
            ? ['dresses', 'shoes', 'hat', 'glasses', 'accessory']
            : ['upper_body', 'lower_body', 'shoes', 'hat', 'glasses', 'accessory'];
    }

    function updateOutfitSummary() {
        const active = getActiveSlots();
        const chosen = [];

        active.forEach((slot) => {
            const fileEl = document.getElementById(`uploadSlot_${slot}`);
            const selEl = document.getElementById(`katalogSlot_${slot}`);
            const cardEl = document.getElementById(`cardSlot_${slot}`);
            const clearEl = document.getElementById(`clearSlot_${slot}`);

            const hasFile = fileEl && fileEl.files && fileEl.files.length > 0;
            const hasKatalog = selEl && selEl.value !== '';
            const filled = hasFile || hasKatalog;

            cardEl.classList.toggle('slot-filled', filled);
            clearEl.classList.toggle('d-none', !filled);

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
        badgeJumlahItem.className = chosen.length > 0 ? 'badge text-bg-success' : 'badge text-bg-secondary';

        if (chosen.length === 0) {
            teksRingkasanOutfit.textContent = 'Belum ada item dipilih. Unggah atau pilih minimal 1 item di atas.';
        } else {
            const estMin = chosen.length * 18;
            const estMax = chosen.length * 32;
            teksRingkasanOutfit.textContent = `${chosen.join(' + ')} • Estimasi render AI: ~${estMin}–${estMax} detik.`;
        }
    }

    // Mode Pakaian Utama: Pisah (Atasan+Bawahan) vs Terusan (Dress)
    document.querySelectorAll('input[name="mode_pakaian_ui"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            inputModePakaian.value = radio.value;
            slotWrappers.forEach((el) => {
                const group = el.getAttribute('data-group');
                if (group === 'semua') {
                    el.classList.remove('d-none');
                } else {
                    el.classList.toggle('d-none', group !== radio.value);
                }
            });
            updateOutfitSummary();
        });
    });

    // Preview & Mutual Exclusivity per Slot (Upload vs Katalog)
    document.querySelectorAll('.input-slot-upload').forEach((inputEl) => {
        const slot = inputEl.getAttribute('data-slot');
        const selEl = document.getElementById(`katalogSlot_${slot}`);
        const thumbEl = document.getElementById(`thumbSlot_${slot}`);

        inputEl.addEventListener('change', () => {
            if (inputEl.files && inputEl.files[0]) {
                selEl.value = '';
                thumbEl.src = URL.createObjectURL(inputEl.files[0]);
                thumbEl.classList.remove('d-none');
            } else if (!selEl.value) {
                thumbEl.classList.add('d-none');
            }
            updateOutfitSummary();
        });
    });

    document.querySelectorAll('.select-slot-katalog').forEach((selEl) => {
        const slot = selEl.getAttribute('data-slot');
        const inputEl = document.getElementById(`uploadSlot_${slot}`);
        const thumbEl = document.getElementById(`thumbSlot_${slot}`);

        selEl.addEventListener('change', () => {
            const opt = selEl.options[selEl.selectedIndex];
            const url = opt ? opt.getAttribute('data-gambar') : '';
            if (selEl.value && url) {
                inputEl.value = '';
                thumbEl.src = url;
                thumbEl.classList.remove('d-none');
            } else {
                if (selEl.value && !url) {
                    alert('Item katalog ini belum memiliki file gambar di storage.');
                    selEl.value = '';
                }
                if (!inputEl.files || inputEl.files.length === 0) {
                    thumbEl.classList.add('d-none');
                }
            }
            updateOutfitSummary();
        });

        // Init bila ada old() value
        if (selEl.value) selEl.dispatchEvent(new Event('change'));
    });

    document.querySelectorAll('.btn-clear-slot').forEach((btn) => {
        btn.addEventListener('click', () => {
            const slot = btn.getAttribute('data-slot');
            document.getElementById(`uploadSlot_${slot}`).value = '';
            document.getElementById(`katalogSlot_${slot}`).value = '';
            document.getElementById(`thumbSlot_${slot}`).classList.add('d-none');
            updateOutfitSummary();
        });
    });

    // --- 4. VALIDASI & SUBMIT RENDER FULL OUTFIT ---
    const btnRenderOutfit = document.getElementById('btnRenderOutfit');
    const loadingAiBox = document.getElementById('loadingAiBox');
    const teksLoadingAi = document.getElementById('teksLoadingAi');

    btnRenderOutfit.addEventListener('click', () => {
        const active = getActiveSlots();
        const filledCount = active.filter((slot) => {
            const f = document.getElementById(`uploadSlot_${slot}`);
            const s = document.getElementById(`katalogSlot_${slot}`);
            return (f && f.files && f.files.length > 0) || (s && s.value !== '');
        }).length;

        if (filledCount === 0) {
            alert('Pilih atau unggah minimal 1 item outfit (baju, celana, sepatu, topi, kacamata, atau aksesoris) terlebih dahulu.');
            return;
        }

        const modeTubuh = inputModeTubuh.value;
        if (modeTubuh === 'profil' && !punyaFotoProfil) {
            alert('Foto badan profil Anda belum diatur. Silakan unggah di menu Profil atau gunakan tab Kamera Live / Upload Lain.');
            return;
        }
        if (modeTubuh === 'kamera') {
            if (!inputFotoKamera.value) {
                if (streamAktif && video.readyState >= 2) {
                    tangkapFrameKamera();
                } else {
                    alert('Nyalakan kamera dan klik "Ambil Foto Sekarang" terlebih dahulu.');
                    return;
                }
            }
        }
        if (modeTubuh === 'upload' && (!inputTubuhUpload.files || inputTubuhUpload.files.length === 0)) {
            alert('Pilih file foto badan pada tab "Upload Lain" terlebih dahulu.');
            return;
        }

        btnRenderOutfit.disabled = true;
        teksLoadingAi.textContent = `AI sedang menggabungkan ${filledCount} item outfit pada foto badan Anda...`;
        loadingAiBox.classList.remove('d-none');
        formTryOn.submit();
    });

    updateOutfitSummary();
</script>
@endsection
