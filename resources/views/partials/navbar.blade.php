<header class="fc-navbar">
    <div class="container d-flex align-items-center justify-content-between gap-2">
        {{-- Brand Logo --}}
        <a class="fc-brand" href="/">
            <span class="fc-brand-icon">
                <i class="bi bi-stars"></i>
            </span>
            <span>Virtual FitCheck</span>
        </a>

        {{-- Centered Pill Navigation Rail (Desktop >= 992px) --}}
        @auth
            <ul class="fc-nav-rail d-none d-lg-flex">
                <li>
                    <a class="fc-nav-link {{ request()->is('/', 'sesi-coba*') ? 'active' : '' }}" href="/sesi-coba">
                        <i class="bi bi-magic"></i><span>Studio AI</span>
                    </a>
                </li>
                <li>
                    <a class="fc-nav-link {{ request()->is('pakaian*') ? 'active' : '' }}" href="/pakaian">
                        <i class="bi bi-bag-heart"></i><span>Katalog</span>
                    </a>
                </li>
                <li>
                    <a class="fc-nav-link {{ request()->is('kategori*') ? 'active' : '' }}" href="/kategori">
                        <i class="bi bi-grid"></i><span>Kategori</span>
                    </a>
                </li>
                <li>
                    <a class="fc-nav-link {{ request()->is('pengguna*') ? 'active' : '' }}" href="/pengguna">
                        <i class="bi bi-people"></i><span>Pengguna</span>
                    </a>
                </li>
            </ul>
        @endauth

        {{-- Right Action Controls --}}
        <div class="d-flex align-items-center gap-2">
            {{-- Light / Dark Mode Switch --}}
            <button type="button" class="fc-icon-btn" data-toggle-theme title="Ubah Mode Terang / Gelap" aria-label="Ubah Tema">
                <i class="bi bi-moon-stars-fill" data-theme-icon></i>
            </button>

            @auth
                @php
                    $hasAvatar = !empty(Auth::user()->foto_tubuh) && str_contains(Auth::user()->foto_tubuh, '/');
                @endphp
                <a href="/profil" class="fc-user-pill d-none d-lg-inline-flex {{ request()->is('profil*') ? 'border-primary' : '' }}">
                    @if ($hasAvatar)
                        <img src="{{ asset('storage/' . Auth::user()->foto_tubuh) }}" alt="{{ Auth::user()->nama }}" class="fc-avatar-xs">
                    @else
                        <span class="fc-avatar-xs">{{ strtoupper(substr(Auth::user()->nama, 0, 1)) }}</span>
                    @endif
                    <span>{{ Auth::user()->nama }}</span>
                </a>

                <form method="POST" action="/logout" class="d-inline">
                    @csrf
                    <button type="submit" class="fc-icon-btn text-danger" title="Keluar Akun" aria-label="Keluar">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            @else
                <a href="/login" class="btn btn-sm btn-fc-soft px-3 {{ request()->is('login') ? 'active' : '' }}">Masuk</a>
                <a href="/register" class="btn btn-sm btn-fc-primary px-3">Daftar</a>
            @endauth
        </div>
    </div>
</header>

{{-- Floating Glass Bottom Dock (Mobile < 992px) --}}
@auth
<nav class="fc-mobile-dock d-lg-none" aria-label="Navigasi Mobile">
    <div class="row g-1 text-center mx-0">
        <div class="col">
            <a href="/sesi-coba" class="fc-dock-item {{ request()->is('/', 'sesi-coba*') ? 'active' : '' }}">
                <i class="bi bi-magic"></i>
                <span>Studio</span>
            </a>
        </div>
        <div class="col">
            <a href="/pakaian" class="fc-dock-item {{ request()->is('pakaian*') ? 'active' : '' }}">
                <i class="bi bi-bag-heart"></i>
                <span>Katalog</span>
            </a>
        </div>
        <div class="col">
            <a href="/kategori" class="fc-dock-item {{ request()->is('kategori*') ? 'active' : '' }}">
                <i class="bi bi-grid"></i>
                <span>Kategori</span>
            </a>
        </div>
        <div class="col">
            <a href="/pengguna" class="fc-dock-item {{ request()->is('pengguna*') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>User</span>
            </a>
        </div>
        <div class="col">
            <a href="/profil" class="fc-dock-item {{ request()->is('profil*') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i>
                <span>Profil</span>
            </a>
        </div>
    </div>
</nav>
@endauth
