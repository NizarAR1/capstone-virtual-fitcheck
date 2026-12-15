<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'Virtual FitCheck — AI Fashion Studio')</title>

    {{-- Anti-flash theme initializer --}}
    <script>
        (function () {
            var t = localStorage.getItem('fitcheck_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fitcheck-modern.css') }}" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 @auth has-mobile-dock @endauth">

    @include('partials.navbar')

    <main class="container py-3 py-lg-4 flex-grow-1">
        @if (session('sukses'))
            @include('partials.alert', ['pesan' => session('sukses')])
        @endif

        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-4 d-flex align-items-center gap-2 fc-animate" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div><strong>Perhatian:</strong> {{ session('warning') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm rounded-4 fc-animate" role="alert">
                <div class="d-flex align-items-center gap-2 fw-bold mb-1">
                    <i class="bi bi-x-circle-fill"></i>
                    <span>Periksa kembali input Anda:</span>
                </div>
                <ul class="mb-0 ps-4 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @include('partials.footer')

    {{-- Global Modal: Perbandingan Interaktif Before–After --}}
    <div class="modal fade" id="fcGlobalBaModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 overflow-hidden shadow-lg">
                <div class="modal-header border-bottom">
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="fcModalBaTitle">Perbandingan Before–After</h6>
                        <div class="small fc-muted" id="fcModalBaSub"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="fc-ba-wrap mx-auto" id="fcModalBaWrap" style="max-width: 460px;">
                        <img id="fcModalBaBefore" class="fc-ba-img" alt="Foto Sebelum">
                        <div class="fc-ba-after-layer">
                            <img id="fcModalBaAfter" class="fc-ba-img" alt="Hasil Render AI">
                        </div>
                        <div class="fc-ba-line">
                            <div class="fc-ba-knob"><i class="bi bi-arrows-expand-vertical" style="transform: rotate(90deg);"></i></div>
                        </div>
                        <span class="fc-ba-pill fc-ba-pill-left">Before</span>
                        <span class="fc-ba-pill fc-ba-pill-right">Hasil AI</span>
                    </div>
                    <div class="mx-auto mt-3" style="max-width: 460px;">
                        <input type="range" class="form-range fc-ba-range" min="0" max="100" value="50" aria-label="Geser perbandingan">
                        <div class="text-center small fc-muted">Geser kiri atau kanan untuk membandingkan foto asli dengan hasil render AI.</div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-fc-soft px-3" data-bs-dismiss="modal">Tutup</button>
                    <a id="fcModalBaDownload" href="#" download class="btn btn-sm btn-fc-primary px-3">
                        <i class="bi bi-download me-1"></i>Unduh Hasil AI
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Global Modal: Image Zoom Lightbox --}}
    <div class="modal fade" id="fcGlobalImgModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 overflow-hidden shadow-lg">
                <div class="modal-header border-bottom py-2 px-3">
                    <span class="fw-bold small" id="fcZoomImgTitle">Pratinjau Gambar</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-2 text-center" style="background: #0d111a;">
                    <img id="fcZoomImgEl" src="" alt="Zoom" class="img-fluid rounded-3" style="max-height: 76vh; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/fitcheck-ui.js') }}"></script>
    @yield('scripts')
</body>
</html>
