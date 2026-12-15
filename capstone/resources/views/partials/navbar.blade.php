<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #0F766E;">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/">Virtual FitCheck</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navUtama">
            <ul class="navbar-nav me-auto">
                @auth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('/', 'sesi-coba*') ? 'active fw-bold' : '' }}" href="/sesi-coba">Studio Outfit AI</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('pakaian*') ? 'active fw-bold' : '' }}" href="/pakaian">Katalog Item</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('kategori*') ? 'active fw-bold' : '' }}" href="/kategori">Kategori</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('pengguna*') ? 'active fw-bold' : '' }}" href="/pengguna">Pengguna</a>
                    </li>
                @endauth
            </ul>
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                @auth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('profil*') ? 'active fw-bold' : '' }}" href="/profil">
                            Profil ({{ Auth::user()->nama }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <form method="POST" action="/logout" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light">Keluar</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('login') ? 'active fw-bold' : '' }}" href="/login">Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-sm btn-light fw-semibold" href="/register" style="color: #0F766E;">Daftar</a>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
