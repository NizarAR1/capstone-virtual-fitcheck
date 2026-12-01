<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
            <i class="bi bi-camera-reels-fill text-info"></i>
            <span>Virtual FitCheck</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home', 'sesi-coba.*') ? 'active fw-semibold text-info' : '' }}" href="{{ route('sesi-coba.index') }}">
                        <i class="bi bi-stars me-1"></i> Studio Try-On
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('pakaian.*') ? 'active fw-semibold text-info' : '' }}" href="{{ route('pakaian.index') }}">
                        <i class="bi bi-bag-heart me-1"></i> Katalog Baju
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('kategori.*') ? 'active fw-semibold text-info' : '' }}" href="{{ route('kategori.index') }}">
                        <i class="bi bi-tags me-1"></i> Master Kategori
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('pengguna.*') ? 'active fw-semibold text-info' : '' }}" href="{{ route('pengguna.index') }}">
                        <i class="bi bi-people me-1"></i> Pengguna
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
