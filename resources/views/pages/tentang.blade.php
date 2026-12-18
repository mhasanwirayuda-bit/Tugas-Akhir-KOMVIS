@extends('layouts.app')

@section('title', 'Tentang Proyek — AksaraScan')

@section('content')
<section class="as-page-header">
    <div class="container position-relative z-1">
        <span class="as-pill-badge as-pill-badge-dark mb-3">
            <i class="bi bi-info-circle"></i>Tentang AksaraScan
        </span>
        <h1 class="fw-bold mb-2">Mengenal Sistem & Latar Belakang Proyek</h1>
        <p class="mb-0 text-light opacity-75" style="max-width: 680px;">
            Inisiatif tugas akhir bidang Computer Vision untuk menjembatani pelestarian Aksara Lampung dengan teknologi pengenalan citra modern.
        </p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        {{-- Apa itu AksaraScan & Latar Belakang --}}
        <div class="row g-4 mb-5">
            <div class="col-lg-6">
                <div class="as-card p-4 p-lg-5 h-100">
                    <div class="as-icon-box mb-3">
                        <i class="bi bi-window-stack"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Apa itu AksaraScan?</h3>
                    <p class="text-muted">
                        <strong>AksaraScan</strong> adalah aplikasi web edukatif berbasis Computer Vision yang dirancang untuk mengenali, memperkenalkan, dan melatih pemahaman masyarakat terhadap <strong>{{ $totalCharacters }} induk huruf (Kelabai Surat) Aksara Lampung</strong>.
                    </p>
                    <p class="text-muted mb-0">
                        Melalui antarmuka yang bersih dan intuitif, pengguna dapat mengunggah citra aksara untuk diidentifikasi, menelusuri katalog pembelajaran karakter, mengikuti kuis interaktif, serta meninjau riwayat pemindaian.
                    </p>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="as-card p-4 p-lg-5 h-100">
                    <div class="as-icon-box mb-3">
                        <i class="bi bi-journal-code"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Latar Belakang Proyek</h3>
                    <p class="text-muted">
                        Aksara Lampung merupakan warisan budaya tulis daerah Lampung yang penting untuk dijaga eksistensinya. Namun, keterbatasan media belajar interaktif sering membuat generasi muda kesulitan mengenali maupun membedakan tiap karakter aksara.
                    </p>
                    <p class="text-muted mb-0">
                        Proyek tugas akhir ini hadir untuk meneliti dan membangun sistem pendukung pembelajaran berbasis <em>Computer Vision</em> sehingga pengenalan karakter Aksara Lampung dapat dilakukan secara digital, cepat, dan mudah diakses melalui peramban web.
                    </p>
                </div>
            </div>
        </div>

        {{-- Tujuan Pengembangan & Manfaat Budaya --}}
        <div class="row g-4 mb-5">
            <div class="col-lg-6">
                <div class="as-card p-4 h-100">
                    <h4 class="fw-bold mb-3">
                        <i class="bi bi-bullseye text-info me-2" style="color: var(--as-teal-600) !important;"></i>
                        Tujuan Pengembangan
                    </h4>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <li class="d-flex gap-3">
                            <span class="as-step-number flex-shrink-0">1</span>
                            <div>
                                <div class="fw-semibold">Antarmuka Pengenalan Citra</div>
                                <small class="text-muted">Menyediakan antarmuka web yang siap terhubung ke model klasifikasi citra Aksara Lampung.</small>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <span class="as-step-number flex-shrink-0">2</span>
                            <div>
                                <div class="fw-semibold">Media Belajar Terstruktur</div>
                                <small class="text-muted">Menghadirkan katalog 20 induk huruf lengkap dengan pelafalan, kategori fonetik, dan pencarian cepat.</small>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <span class="as-step-number flex-shrink-0">3</span>
                            <div>
                                <div class="fw-semibold">Evaluasi Pemahaman Mandiri</div>
                                <small class="text-muted">Menyediakan kuis pilihan ganda interaktif untuk menguji pengenalan karakter secara langsung.</small>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="as-card p-4 h-100">
                    <h4 class="fw-bold mb-3">
                        <i class="bi bi-heart-pulse text-info me-2" style="color: var(--as-teal-600) !important;"></i>
                        Manfaat untuk Pelestarian Budaya Lampung
                    </h4>
                    <div class="d-grid gap-3">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="fw-semibold mb-1"><i class="bi bi-people me-2 text-primary"></i>Mendekatkan Budaya ke Generasi Digital</div>
                            <small class="text-muted">Menghadirkan Aksara Lampung dalam kemasan aplikasi web modern sehingga lebih menarik bagi pelajar dan mahasiswa.</small>
                        </div>
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="fw-semibold mb-1"><i class="bi bi-mortarboard me-2 text-primary"></i>Pendukung Pembelajaran Muatan Lokal</div>
                            <small class="text-muted">Dapat dimanfaatkan sebagai alat bantu guru dan siswa dalam mengenali bentuk serta cara membaca Kelabai Surat.</small>
                        </div>
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="fw-semibold mb-1"><i class="bi bi-database-check me-2 text-primary"></i>Fondasi Digitalisasi Naskah</div>
                            <small class="text-muted">Menjadi langkah awal riset pengenalan pola karakter lokal dengan pendekatan Computer Vision.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Arsitektur Teknologi --}}
        <div class="as-card p-4 p-lg-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <span class="as-pill-badge mb-2">Arsitektur Sistem</span>
                    <h3 class="fw-bold mb-0">Teknologi yang Digunakan & Rencana Integrasi</h3>
                </div>
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2 rounded-pill">
                    Tahap Saat Ini: Frontend & Simulasi Dummy
                </span>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="p-4 rounded-4 border h-100" style="background: #f8fbff;">
                        <h6 class="fw-bold text-uppercase small text-muted mb-3">
                            <i class="bi bi-check-circle-fill text-success me-1"></i> Lapisan Frontend (Aktif Sekarang)
                        </h6>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge bg-dark-subtle text-dark px-3 py-2">Laravel Framework</span>
                            <span class="badge bg-dark-subtle text-dark px-3 py-2">Blade Template</span>
                            <span class="badge bg-dark-subtle text-dark px-3 py-2">HTML5 & CSS3</span>
                            <span class="badge bg-dark-subtle text-dark px-3 py-2">Bootstrap 5</span>
                            <span class="badge bg-dark-subtle text-dark px-3 py-2">Bootstrap Icons</span>
                            <span class="badge bg-dark-subtle text-dark px-3 py-2">JavaScript (ES6+)</span>
                            <span class="badge bg-dark-subtle text-dark px-3 py-2">localStorage</span>
                        </div>
                        <p class="small text-muted mb-0">
                            Menangani tata letak responsif, navigasi antarhalaman, simulasi prediksi karakter, filter pencarian 20 huruf, kuis interaktif, dan penyimpanan riwayat sementara di sisi klien.
                        </p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="p-4 rounded-4 border h-100" style="background: #f0fdfa;">
                        <h6 class="fw-bold text-uppercase small text-muted mb-3">
                            <i class="bi bi-plug-fill text-info me-1" style="color: var(--as-teal-600) !important;"></i> Lapisan Backend AI & Data (Tahap Integrasi Lanjutan)
                        </h6>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge bg-info-subtle text-dark px-3 py-2">Python Flask API</span>
                            <span class="badge bg-info-subtle text-dark px-3 py-2">OpenCV</span>
                            <span class="badge bg-info-subtle text-dark px-3 py-2">TensorFlow / Keras</span>
                            <span class="badge bg-info-subtle text-dark px-3 py-2">MySQL</span>
                        </div>
                        <p class="small text-muted mb-0">
                            Bertugas menerima unggahan citra dari antarmuka Laravel melalui REST API, menjalankan pra-pemrosesan OpenCV, melakukan inferensi model CNN TensorFlow/Keras pada dataset <strong>Lampung</strong> ({{ $totalCharacters }} kelas, {{ number_format($totalDatasetImages, 0, ',', '.') }} citra PNG 100×100 px di <code>storage/app/datasets/Lampung/</code>), dan menyimpan riwayat ke MySQL.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
