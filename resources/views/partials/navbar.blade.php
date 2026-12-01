<nav class="navbar navbar-expand-lg sticky-top border-bottom" style="backdrop-filter: blur(12px); background-color: rgba(255, 255, 255, 0.88); border-color: rgba(15, 23, 42, 0.07) !important;">
    <div class="container py-1">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2 text-dark" href="{{ route('home') }}" style="letter-spacing: -0.02em;">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white shadow-sm"
                  style="width: 34px; height: 34px; background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);">
                <i class="bi bi-stars"></i>
            </span>
            <span>Virtual FitCheck</span>
        </a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto p-1 rounded-pill bg-light border d-lg-flex flex-lg-row gap-1 mt-3 mt-lg-0" style="border-color: rgba(15, 23, 42, 0.06) !important;">
                <li class="nav-item">
                    <a class="nav-link px-3 py-1 rounded-pill small {{ request()->routeIs('home', 'sesi-coba.*') ? 'active bg-white text-dark fw-semibold shadow-sm' : 'text-secondary fw-medium' }}" href="{{ route('sesi-coba.index') }}">
                        <i class="bi bi-camera me-1 {{ request()->routeIs('home', 'sesi-coba.*') ? 'text-accent' : '' }}"></i>Studio
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 py-1 rounded-pill small {{ request()->routeIs('pakaian.*') ? 'active bg-white text-dark fw-semibold shadow-sm' : 'text-secondary fw-medium' }}" href="{{ route('pakaian.index') }}">
                        <i class="bi bi-bag me-1 {{ request()->routeIs('pakaian.*') ? 'text-accent' : '' }}"></i>Katalog
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 py-1 rounded-pill small {{ request()->routeIs('kategori.*') ? 'active bg-white text-dark fw-semibold shadow-sm' : 'text-secondary fw-medium' }}" href="{{ route('kategori.index') }}">
                        <i class="bi bi-tags me-1 {{ request()->routeIs('kategori.*') ? 'text-accent' : '' }}"></i>Kategori
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 py-1 rounded-pill small {{ request()->routeIs('pengguna.*') ? 'active bg-white text-dark fw-semibold shadow-sm' : 'text-secondary fw-medium' }}" href="{{ route('pengguna.index') }}">
                        <i class="bi bi-people me-1 {{ request()->routeIs('pengguna.*') ? 'text-accent' : '' }}"></i>Pengguna
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
