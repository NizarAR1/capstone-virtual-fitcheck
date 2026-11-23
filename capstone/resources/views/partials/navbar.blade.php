<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #0F766E;">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/">Virtual FitCheck</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navUtama">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('/', 'sesi-coba*') ? 'active fw-bold' : '' }}" href="/sesi-coba">Studio Coba Baju</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('pakaian*') ? 'active fw-bold' : '' }}" href="/pakaian">Katalog Baju</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('kategori*') ? 'active fw-bold' : '' }}" href="/kategori">Kategori</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('pengguna*') ? 'active fw-bold' : '' }}" href="/pengguna">Pengguna</a>
                </li>
            </ul>
        </div>
    </div>
</nav>