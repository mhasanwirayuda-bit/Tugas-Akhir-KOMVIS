<footer class="as-footer pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="{{ asset('images/favicon.svg') }}" alt="Logo AksaraScan" width="38" height="38">
                    <div>
                        <div class="font-display fw-bold fs-5 text-white">Aksara<span class="text-info">Scan</span></div>
                        <div class="small text-info-emphasis" style="color: #5eead4 !important;">"Kenali Aksara, Lestarikan Budaya."</div>
                    </div>
                </div>
                <p class="small mb-3" style="max-width: 420px; color: #94a3b8;">
                    Platform digital edukatif untuk pengenalan dan pembelajaran 20 induk huruf (Kelabai Surat) Aksara Lampung berbasis Computer Vision. Dikembangkan sebagai proyek Tugas Akhir mahasiswa bidang Computer Vision.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge rounded-pill bg-light bg-opacity-10 text-light border border-light border-opacity-10 fw-normal">Laravel Blade</span>
                    <span class="badge rounded-pill bg-light bg-opacity-10 text-light border border-light border-opacity-10 fw-normal">Bootstrap 5</span>
                    <span class="badge rounded-pill bg-light bg-opacity-10 text-light border border-light border-opacity-10 fw-normal">Siap Integrasi Flask · OpenCV · TensorFlow</span>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <h6 class="text-white fw-bold mb-3">Navigasi</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="{{ route('beranda') }}">Beranda</a></li>
                    <li><a href="{{ route('scan') }}">Scan Aksara</a></li>
                    <li><a href="{{ route('belajar') }}">Belajar Aksara</a></li>
                    <li><a href="{{ route('kuis') }}">Kuis Interaktif</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <h6 class="text-white fw-bold mb-3">Fitur Lainnya</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="{{ route('riwayat') }}">Riwayat Scan</a></li>
                    <li><a href="{{ route('tentang') }}">Tentang Proyek</a></li>
                    <li><a href="{{ route('beranda') }}#cara-kerja">Cara Kerja Sistem</a></li>
                </ul>
            </div>

            <div class="col-md-4 col-lg-3">
                <h6 class="text-white fw-bold mb-3">Status Tahap Pengembangan</h6>
                <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-light border-opacity-10 small">
                    <div class="d-flex align-items-center gap-2 text-white fw-semibold mb-1">
                        <i class="bi bi-cpu text-info"></i>
                        <span>Antarmuka Frontend & Simulasi</span>
                    </div>
                    <p class="mb-0 text-secondary" style="color: #cbd5e1 !important; font-size: 0.8rem;">
                        Prediksi scan & riwayat berjalan secara simulasi di sisi klien dan telah terstruktur untuk koneksi API Flask + model CNN serta database MySQL.
                    </p>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 gap-2 small" style="color: #94a3b8;">
            <div>&copy; {{ date('Y') }} AksaraScan — Proyek Tugas Akhir Computer Vision.</div>
            <div>Kenali Aksara, Lestarikan Budaya.</div>
        </div>
    </div>
</footer>
