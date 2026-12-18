<nav class="navbar navbar-expand-lg sticky-top as-navbar" id="mainNavbar">
    <div class="container">
        <a class="as-brand" href="{{ route('beranda') }}">
            <img src="{{ asset('images/favicon.svg') }}" alt="Logo AksaraScan" class="as-brand-logo">
            <span class="as-brand-text">
                <span class="as-brand-name">Aksara<span>Scan</span></span>
                <span class="as-brand-sub">Computer Vision · Lampung</span>
            </span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#aksaraNavbarMenu" aria-controls="aksaraNavbarMenu" aria-expanded="false" aria-label="Buka navigasi">
            <i class="bi bi-list fs-2 text-dark"></i>
        </button>

        <div class="collapse navbar-collapse" id="aksaraNavbarMenu">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link as-nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}" href="{{ route('beranda') }}">
                        <i class="bi bi-house-door me-1"></i>Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link as-nav-link {{ request()->routeIs('scan') ? 'active' : '' }}" href="{{ route('scan') }}">
                        <i class="bi bi-qr-code-scan me-1"></i>Scan Aksara
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link as-nav-link {{ request()->routeIs('belajar') ? 'active' : '' }}" href="{{ route('belajar') }}">
                        <i class="bi bi-book me-1"></i>Belajar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link as-nav-link {{ request()->routeIs('kuis') ? 'active' : '' }}" href="{{ route('kuis') }}">
                        <i class="bi bi-patch-question me-1"></i>Kuis
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link as-nav-link {{ request()->routeIs('riwayat') ? 'active' : '' }}" href="{{ route('riwayat') }}">
                        <i class="bi bi-clock-history me-1"></i>Riwayat
                        <span class="badge rounded-pill bg-info-subtle text-dark ms-1 d-none" id="navHistoryCount">0</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link as-nav-link {{ request()->routeIs('tentang') ? 'active' : '' }}" href="{{ route('tentang') }}">
                        <i class="bi bi-info-circle me-1"></i>Tentang
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('scan') }}" class="btn btn-as-primary btn-sm px-3 py-2">
                    <i class="bi bi-camera me-1"></i>Mulai Scan
                </a>
            </div>
        </div>
    </div>
</nav>
