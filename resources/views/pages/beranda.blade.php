@extends('layouts.app')

@section('title', 'AksaraScan — Lestarikan Aksara Lampung di Era Digital')

@section('content')
{{-- 1. HERO SECTION --}}
<section class="as-hero">
    <div class="container position-relative z-1">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="as-pill-badge as-pill-badge-dark mb-3">
                    <i class="bi bi-stars"></i>
                    <span>Proyek Tugas Akhir · Computer Vision</span>
                </div>

                <h1 class="as-hero-title mb-3">
                    Lestarikan <span class="text-accent">Aksara Lampung</span> di Era Digital
                </h1>

                <p class="as-hero-desc mb-4">
                    <strong>AksaraScan</strong> adalah platform pengenalan dan pembelajaran 20 induk huruf (<em>Kelabai Surat</em>) Aksara Lampung berbasis Computer Vision. Unggah citra aksara, pelajari pelafalannya, dan uji pemahamanmu melalui kuis interaktif.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="{{ route('scan') }}" class="btn btn-as-primary btn-lg px-4">
                        <i class="bi bi-qr-code-scan me-2"></i>Mulai Scan
                    </a>
                    <a href="{{ route('belajar') }}" class="btn btn-as-outline-light btn-lg px-4">
                        <i class="bi bi-book-half me-2"></i>Pelajari Aksara
                    </a>
                </div>

                <div class="row g-3 pt-2">
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-light border-opacity-10">
                            <div class="font-display fw-bold fs-4 text-white">{{ $totalCharacters }}</div>
                            <div class="small" style="color: #cbd5e1;">Induk Huruf</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-light border-opacity-10">
                            <div class="font-display fw-bold fs-4 text-info" style="color: #5eead4 !important;">{{ number_format($totalDatasetImages, 0, ',', '.') }}</div>
                            <div class="small" style="color: #cbd5e1;">Citra Dataset</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-light border-opacity-10">
                            <div class="font-display fw-bold fs-4 text-white">Flask</div>
                            <div class="small" style="color: #cbd5e1;">API Ready</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 text-center">
                <img src="{{ asset('images/hero-cv-visual.svg') }}"
                     alt="Ilustrasi Alur Pengenalan Aksara Lampung AksaraScan"
                     class="img-fluid as-hero-visual rounded-4">
            </div>
        </div>
    </div>
</section>

{{-- 2. PENGENALAN AKSARA LAMPUNG --}}
<section class="py-5 my-lg-3">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <span class="as-pill-badge mb-3">
                    <i class="bi bi-compass"></i>Warisan Budaya Nusantara
                </span>
                <h2 class="fw-bold mb-3">Mengenal <em>Kelabai Surat</em> Aksara Lampung</h2>
                <p class="text-muted mb-3">
                    Aksara Lampung atau <strong>Had Lampung</strong> merupakan sistem tulisan tradisional masyarakat Lampung yang memiliki 20 huruf induk yang disebut <em>Kelabai Surat</em>, mulai dari <strong>Ka, Ga, Nga</strong> hingga <strong>Ha, Gha</strong>.
                </p>
                <p class="text-muted mb-4">
                    Di tengah perkembangan teknologi digital, pemanfaatan Computer Vision membuka peluang baru agar generasi muda dapat mengenali karakter aksara secara cepat, interaktif, dan menyenangkan.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('belajar') }}" class="btn btn-as-navy">
                        <i class="bi bi-grid-3x3-gap me-2"></i>Jelajahi 20 Karakter
                    </a>
                    <a href="{{ route('kuis') }}" class="btn btn-as-soft px-3 py-2">
                        <i class="bi bi-lightning-charge me-1"></i>Uji Pemahaman
                    </a>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="as-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0">Cuplikan Induk Huruf (Dataset Lampung)</h6>
                            <small class="text-muted">Citra spesimen asli dari dataset 20 kelas Aksara Lampung ({{ number_format($totalDatasetImages, 0, ',', '.') }} gambar)</small>
                        </div>
                        <a href="{{ route('belajar') }}" class="small fw-semibold text-decoration-none" style="color: var(--as-teal-600);">
                            Lihat semua ({{ $totalCharacters }}) <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <div class="row g-3">
                        @foreach($previewCharacters as $char)
                            <div class="col-6 col-sm-4">
                                <div class="aksara-specimen h-100">
                                    <div class="aksara-specimen-code">{{ $char['code'] }}</div>
                                    <div class="aksara-glyph-frame">
                                        <img src="{{ asset($char['image_path']) }}" alt="Aksara Lampung {{ $char['name'] }}">
                                    </div>
                                    <div class="fw-bold text-white">{{ $char['name'] }}</div>
                                    <div class="small text-light opacity-75">{{ $char['phonetic'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <div class="as-ornament-divider my-2"></div>
</div>

{{-- 3. KEUNGGULAN AKSARASCAN --}}
<section class="py-5">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 660px;">
            <span class="as-pill-badge mb-2">
                <i class="bi bi-gem"></i>Mengapa AksaraScan
            </span>
            <h2 class="fw-bold mb-2">Dirancang untuk Edukasi & Riset Computer Vision</h2>
            <p class="text-muted mb-0">
                Menggabungkan antarmuka modern yang ramah pelajar dengan arsitektur kode yang siap terhubung ke pipeline pengenalan citra.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="as-card as-card-hover p-4 h-100">
                    <div class="as-icon-box mb-3">
                        <i class="bi bi-bounding-box-circles"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Siap Integrasi CV</h5>
                    <p class="text-muted small mb-0">
                        Modul pemindaian dirancang modular agar siap disambungkan ke API Python Flask, OpenCV, dan model CNN TensorFlow/Keras.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="as-card as-card-hover p-4 h-100">
                    <div class="as-icon-box mb-3">
                        <i class="bi bi-journal-bookmark-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Katalog 20 Huruf</h5>
                    <p class="text-muted small mb-0">
                        Pelajari 20 karakter dasar Aksara Lampung lengkap dengan pengelompokan fonetik, pelafalan, pencarian, dan modal detail.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="as-card as-card-hover p-4 h-100">
                    <div class="as-icon-box mb-3">
                        <i class="bi bi-controller"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Kuis Interaktif</h5>
                    <p class="text-muted small mb-0">
                        Latih daya ingat melalui kuis pilihan ganda dinamis dengan indikator progres, umpan balik instan, dan evaluasi skor.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="as-card as-card-hover p-4 h-100">
                    <div class="as-icon-box mb-3">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Riwayat Lokal Cepat</h5>
                    <p class="text-muted small mb-0">
                        Hasil pemindaian tersimpan otomatis di browser (<code>localStorage</code>) untuk uji coba cepat sebelum integrasi database MySQL.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 4. CARA KERJA SISTEM --}}
<section class="py-5 bg-white border-top border-bottom" id="cara-kerja">
    <div class="container py-2">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="as-pill-badge mb-2">
                <i class="bi bi-diagram-3"></i>Alur Sistem
            </span>
            <h2 class="fw-bold mb-2">Cara Kerja AksaraScan</h2>
            <p class="text-muted mb-0">
                Tahapan pemrosesan gambar dari unggahan pengguna hingga identifikasi karakter (tahap saat ini menjalankan simulasi frontend).
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="as-card p-4 h-100 border-0 bg-light bg-opacity-75">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="as-step-number">01</span>
                        <i class="bi bi-cloud-arrow-up fs-3 text-secondary opacity-50"></i>
                    </div>
                    <h6 class="fw-bold">Unggah Citra Aksara</h6>
                    <p class="text-muted small mb-0">
                        Pengguna menyeret atau memilih file gambar karakter Aksara Lampung melalui area upload interaktif dan melihat pratinjau.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="as-card p-4 h-100 border-0 bg-light bg-opacity-75">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="as-step-number">02</span>
                        <i class="bi bi-sliders fs-3 text-secondary opacity-50"></i>
                    </div>
                    <h6 class="fw-bold">Pra-pemrosesan OpenCV</h6>
                    <p class="text-muted small mb-0">
                        Pada integrasi backend nanti, gambar dinormalisasi (grayscale, thresholding, resize) menggunakan OpenCV agar siap diklasifikasi.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="as-card p-4 h-100 border-0 bg-light bg-opacity-75">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="as-step-number">03</span>
                        <i class="bi bi-cpu fs-3 text-secondary opacity-50"></i>
                    </div>
                    <h6 class="fw-bold">Klasifikasi Model CNN</h6>
                    <p class="text-muted small mb-0">
                        API Python Flask meneruskan citra ke model TensorFlow/Keras (saat ini disimulasikan dengan data dummy di sisi frontend).
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="as-card p-4 h-100 border-0 bg-light bg-opacity-75">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="as-step-number">04</span>
                        <i class="bi bi-check2-circle fs-3 text-secondary opacity-50"></i>
                    </div>
                    <h6 class="fw-bold">Hasil & Pembelajaran</h6>
                    <p class="text-muted small mb-0">
                        Nama karakter, tingkat confidence simulasi, cara membaca, dan catatan riwayat langsung ditampilkan kepada pengguna.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 5. CALL TO ACTION --}}
<section class="py-5 mt-3">
    <div class="container">
        <div class="rounded-4 p-4 p-lg-5 text-white position-relative overflow-hidden"
             style="background: linear-gradient(135deg, #0b1c36 0%, #163868 65%, #0d9488 100%); box-shadow: var(--as-shadow-lg);">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge bg-white bg-opacity-10 text-info mb-2 px-3 py-2 rounded-pill" style="color: #99f6e4 !important;">
                        "Kenali Aksara, Lestarikan Budaya."
                    </span>
                    <h3 class="fw-bold mb-2">Siap Mencoba Pengenalan & Pembelajaran Aksara Lampung?</h3>
                    <p class="mb-0 text-light opacity-75">
                        Mulai uji simulasi pemindaian gambar atau pelajari 20 karakter dasar Kelabai Surat sekarang.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                        <a href="{{ route('scan') }}" class="btn btn-as-primary px-4">
                            <i class="bi bi-qr-code-scan me-1"></i>Scan Sekarang
                        </a>
                        <a href="{{ route('tentang') }}" class="btn btn-as-outline-light px-3">
                            Tentang Proyek
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
