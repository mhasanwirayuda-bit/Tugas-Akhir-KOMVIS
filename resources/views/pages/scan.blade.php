@extends('layouts.app')

@section('title', 'Scan Aksara — AksaraScan')

@section('content')
<section class="as-page-header">
    <div class="container position-relative z-1">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <span class="as-pill-badge as-pill-badge-dark mb-3">
                    <i class="bi bi-qr-code-scan"></i>Pengenalan Karakter
                </span>
                <h1 class="fw-bold mb-2">Scan Aksara Lampung</h1>
                <p class="mb-0 text-light opacity-75" style="max-width: 650px;">
                    Unggah atau ambil foto <strong>satu karakter</strong> Aksara Lampung untuk dikenali oleh model <strong>CNN TensorFlow/Keras</strong> melalui layanan preprocessing <strong>OpenCV + Python Flask</strong>.
                </p>
            </div>
            <div>
                <a href="{{ route('riwayat') }}" class="btn btn-as-outline-light">
                    <i class="bi bi-clock-history me-1"></i>Lihat Riwayat Scan
                </a>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        {{-- Status Layanan Model CNN & Flask --}}
        <div class="alert border-0 shadow-sm rounded-4 d-flex align-items-start gap-3 mb-4 p-3 p-md-4"
             id="serviceStatusAlert"
             style="background: #eff6ff; color: #1e3a8a;">
            <i class="bi bi-cpu-fill fs-4 mt-1 text-primary" id="serviceStatusIcon"></i>
            <div>
                <div class="fw-bold mb-1" id="serviceStatusTitle">Memeriksa Status Layanan Pengenalan...</div>
                <div class="small mb-0" id="serviceStatusDesc">
                    Menghubungkan ke backend Laravel &rarr; Python Flask (OpenCV + CNN). Sistem tahap ini difokuskan untuk mengenali <strong>satu karakter Aksara Lampung per gambar</strong>.
                </div>
            </div>
        </div>

        <div class="row g-4">
            {{-- Kolom Kiri: Upload / Kamera & Preview --}}
            <div class="col-lg-6">
                <div class="as-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-image me-2 text-info" style="color: var(--as-teal-600) !important;"></i>1. Unggah Citra Aksara</h5>
                        <button type="button" class="btn btn-sm btn-as-soft" id="btnSampleImage">
                            <i class="bi bi-magic me-1"></i>Coba Gambar Contoh
                        </button>
                    </div>

                    {{-- Pilihan Metode Scan --}}
                    <div class="as-method-switcher mb-3" role="tablist" aria-label="Pilih metode input gambar">
                        <button type="button"
                                class="as-method-btn active"
                                id="tabMethodUpload"
                                role="tab"
                                aria-selected="true"
                                aria-controls="uploadPanel">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <span>Upload Gambar</span>
                        </button>
                        <button type="button"
                                class="as-method-btn"
                                id="tabMethodCamera"
                                role="tab"
                                aria-selected="false"
                                aria-controls="cameraPanel">
                            <i class="bi bi-camera-video"></i>
                            <span>Gunakan Kamera</span>
                        </button>
                    </div>

                    {{-- Panel 1A: Upload Gambar (Dropzone) --}}
                    <div id="uploadPanel" role="tabpanel" aria-labelledby="tabMethodUpload">
                        <div class="as-dropzone mb-3" id="dropzoneArea" tabindex="0" role="button" aria-label="Area unggah gambar dengan drag and drop">
                            <input type="file" id="imageInput" class="d-none" accept="image/png,image/jpeg,image/webp">
                            <div class="mb-2">
                                <span class="as-icon-box rounded-circle mx-auto">
                                    <i class="bi bi-cloud-arrow-up-fill"></i>
                                </span>
                            </div>
                            <h6 class="fw-bold mb-1">Seret & Lepaskan Gambar di Sini</h6>
                            <p class="text-muted small mb-3">Mendukung format JPG, PNG, atau WEBP (maks. 5 MB)</p>
                            <button type="button" class="btn btn-as-navy btn-sm px-4" id="btnChooseImage">
                                <i class="bi bi-folder2-open me-1"></i>Pilih Gambar
                            </button>
                        </div>
                    </div>

                    {{-- Panel 1B: Kontrol Kamera Langsung --}}
                    <div id="cameraPanel" class="as-camera-panel mb-3 d-none" role="tabpanel" aria-labelledby="tabMethodCamera">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="small fw-semibold text-dark">
                                <i class="bi bi-camera me-1 text-info" style="color: var(--as-teal-600) !important;"></i>
                                <span id="cameraStatusText">Kamera siap diaktifkan</span>
                            </div>
                            <span class="badge rounded-pill bg-secondary-subtle text-dark" id="cameraDeviceBadge">Nonaktif</span>
                        </div>

                        <div class="as-camera-controls">
                            <button type="button" class="btn btn-as-primary btn-sm" id="btnStartCamera">
                                <i class="bi bi-camera-video-fill me-1"></i>Mulai Kamera
                            </button>
                            <button type="button" class="btn btn-as-navy btn-sm d-none" id="btnCapturePhoto" disabled>
                                <i class="bi bi-camera-fill me-1"></i>Ambil Foto
                            </button>
                            <button type="button" class="btn btn-as-soft btn-sm d-none" id="btnSwitchCamera">
                                <i class="bi bi-arrow-repeat me-1"></i>Ganti Kamera
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm d-none" id="btnRetakePhoto">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Ulangi Foto
                            </button>
                            <button type="button" class="btn btn-success btn-sm d-none" id="btnUseCapturedPhoto">
                                <i class="bi bi-check2-circle me-1"></i>Gunakan Foto Ini
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnStopCamera">
                                <i class="bi bi-camera-video-off me-1"></i>Matikan Kamera
                            </button>
                        </div>

                        <div class="alert alert-warning py-2 px-3 small mt-3 mb-0 d-none" id="cameraErrorBox" role="alert">
                            <div class="d-flex flex-column gap-2">
                                <span id="cameraErrorText">-</span>
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-dark" id="btnFallbackUpload">
                                        <i class="bi bi-upload me-1"></i>Beralih ke Upload Gambar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-danger py-2 px-3 small d-none mb-3" id="uploadErrorBox" role="alert"></div>

                    {{-- Preview Container (Dipakai bersama untuk Upload, Video Kamera & Hasil Foto) --}}
                    <div class="as-preview-stage mb-3" id="previewStage">
                        <div class="as-scan-beam"></div>

                        <div class="text-center text-light opacity-75 p-4" id="previewEmptyState">
                            <i class="bi bi-aspect-ratio fs-1 d-block mb-2 text-info"></i>
                            <div class="small fw-semibold" id="previewEmptyTitle">Pratinjau Gambar Belum Tersedia</div>
                            <div class="small opacity-75" id="previewEmptySubtitle">Pilih atau seret gambar karakter untuk melihat pratinjau.</div>
                        </div>

                        {{-- Live Video Kamera --}}
                        <div class="as-camera-viewport d-none" id="cameraViewport">
                            <video id="cameraVideo" class="as-camera-video" autoplay playsinline muted></video>
                            <div class="as-camera-guide" aria-hidden="true"></div>
                            <span class="as-camera-live-pill">
                                <span class="as-live-dot"></span>
                                <span>Kamera Aktif</span>
                            </span>
                        </div>

                        <img src="" alt="Pratinjau citra aksara" id="imagePreview" class="d-none">
                        <canvas id="cameraCaptureCanvas" class="d-none"></canvas>
                    </div>

                    {{-- File Metadata --}}
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted bg-light rounded-3 px-3 py-2 mb-4 d-none" id="fileMetaBar">
                        <span><i class="bi bi-file-earmark-image me-1"></i><strong id="metaFileName">-</strong></span>
                        <span id="metaFileDetails">-</span>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="mt-auto d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-as-primary flex-grow-1 py-2" id="btnStartScan" disabled>
                            <i class="bi bi-cpu me-2"></i>Mulai Pengenalan
                        </button>
                        <button type="button" class="btn btn-outline-secondary px-4 py-2" id="btnResetScan" disabled>
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                        </button>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Hasil Prediksi --}}
            <div class="col-lg-6">
                <div class="as-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-clipboard2-data me-2 text-info" style="color: var(--as-teal-600) !important;"></i>2. Hasil Prediksi</h5>
                        <span class="badge rounded-pill bg-secondary-subtle text-dark" id="scanModeBadge">Menunggu Gambar</span>
                    </div>

                    {{-- State Awal --}}
                    <div class="flex-grow-1 d-flex flex-column justify-content-center align-items-center text-center py-5" id="resultEmptyState">
                        <div class="as-icon-box rounded-circle mb-3" style="width: 68px; height: 68px; font-size: 1.8rem;">
                            <i class="bi bi-search"></i>
                        </div>
                        <h6 class="fw-bold mb-1">Belum Ada Hasil Pengenalan</h6>
                        <p class="text-muted small mb-0" style="max-width: 340px;">
                            Unggah gambar lalu klik tombol <strong>Mulai Pengenalan</strong> untuk melihat simulasi karakter, tingkat confidence, dan cara membacanya.
                        </p>
                    </div>

                    {{-- State Loading --}}
                    <div class="flex-grow-1 d-flex flex-column justify-content-center align-items-center text-center py-5 d-none" id="resultLoadingState">
                        <div class="spinner-border text-info mb-3" role="status" style="width: 3rem; height: 3rem;">
                            <span class="visually-hidden">Memproses...</span>
                        </div>
                        <h6 class="fw-bold mb-1">Memproses Citra dengan OpenCV & CNN...</h6>
                        <p class="text-muted small mb-0">Mengirim gambar ke Python Flask, menormalisasi ROI karakter, dan menghitung probabilitas 20 kelas.</p>
                    </div>

                    {{-- State Error / Layanan Tidak Tersedia / Gambar Tidak Jelas --}}
                    <div class="flex-grow-1 d-flex flex-column justify-content-center align-items-center text-center py-4 d-none" id="resultErrorState">
                        <div class="as-icon-box rounded-circle mb-3 bg-danger-subtle text-danger" style="width: 68px; height: 68px; font-size: 1.8rem;">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <h6 class="fw-bold mb-2 text-danger" id="resultErrorTitle">Pengenalan Tidak Dapat Diproses</h6>
                        <p class="text-muted small mb-3" id="resultErrorDesc" style="max-width: 400px;">-</p>
                    </div>

                    {{-- State Hasil --}}
                    <div class="d-none flex-grow-1 d-flex flex-column" id="resultContentState">
                        <div class="alert alert-warning py-2 px-3 small d-none mb-3" id="lowConfidenceWarning">
                            <i class="bi bi-exclamation-circle-fill me-1"></i>
                            <span id="lowConfidenceText">Hasil belum meyakinkan.</span>
                        </div>

                        <div class="p-4 rounded-4 text-white mb-3" style="background: linear-gradient(135deg, #0b1c36 0%, #163868 100%);">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 bg-white p-2 flex-shrink-0" style="width: 72px; height: 72px;">
                                        <img src="{{ asset('images/aksara/ka.png') }}" alt="Referensi Dataset" id="resRefImage" class="w-100 h-100 object-fit-contain">
                                    </div>
                                    <div>
                                        <span class="badge bg-info text-dark mb-1" id="resStatusBadge">Prediksi CNN</span>
                                        <div class="small text-info-emphasis" style="color: #5eead4 !important;">Karakter Teridentifikasi:</div>
                                        <h2 class="h1 fw-bold mb-0" id="resCharName">-</h2>
                                        <div class="small opacity-75" id="resCharCode">Kode Kelas: -</div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="small opacity-75">Probabilitas Model</div>
                                    <div class="font-display fw-bold fs-2" style="color: #5eead4;" id="resConfidenceText">0%</div>
                                </div>
                            </div>

                            <div class="mt-3">
                                <div class="as-progress bg-white bg-opacity-10">
                                    <div class="as-progress-bar h-100" id="resConfidenceBar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="d-flex justify-content-between small mt-1 opacity-75">
                                    <span>0%</span>
                                    <span id="resThresholdLabel">Ambang keyakinan (validasi): -</span>
                                    <span>100%</span>
                                </div>
                            </div>
                        </div>

                        {{-- Probabilitas Top-5 --}}
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <h6 class="fw-bold small text-uppercase text-muted mb-2"><i class="bi bi-bar-chart-line me-1 text-primary"></i>Distribusi Probabilitas Teratas (Softmax CNN)</h6>
                            <div class="d-grid gap-2" id="resProbabilitiesList"></div>
                        </div>

                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <h6 class="fw-bold mb-2"><i class="bi bi-volume-up me-2 text-primary"></i>Cara Membaca & Informasi Karakter</h6>
                            <div class="row g-2 small mb-2">
                                <div class="col-sm-6">
                                    <span class="text-muted">Pelafalan:</span>
                                    <strong class="ms-1" id="resReading">-</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted">Kelompok:</span>
                                    <strong class="ms-1" id="resGroup">-</strong>
                                </div>
                                <div class="col-12">
                                    <span class="text-muted">Contoh Kata Lampung:</span>
                                    <strong class="ms-1" id="resExample">-</strong>
                                </div>
                            </div>
                            <p class="small text-muted mb-0" id="resDescription">-</p>
                        </div>

                        <div class="alert alert-success py-2 px-3 small d-flex align-items-center justify-content-between gap-2 mb-3 d-none" id="savedNotice">
                            <span><i class="bi bi-check-circle-fill me-1"></i>Tersimpan otomatis ke Riwayat Scan (<code>localStorage</code>).</span>
                            <a href="{{ route('riwayat') }}" class="fw-bold text-success text-decoration-none">Buka Riwayat &rarr;</a>
                        </div>

                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <a href="{{ route('belajar') }}" class="btn btn-as-soft flex-grow-1 py-2" id="btnLearnCharacter">
                                <i class="bi bi-book me-1"></i>Pelajari Karakter Ini
                            </a>
                            <a href="{{ route('kuis') }}" class="btn btn-as-navy py-2 px-3">
                                <i class="bi bi-patch-question me-1"></i>Latihan Kuis
                            </a>
                        </div>
                    </div>

                    {{-- Visualisasi Preprocessing OpenCV (Debugging) --}}
                    <div class="mt-3 p-3 rounded-3 border bg-white d-none" id="preprocessDebugBox">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="fw-bold small"><i class="bi bi-sliders2 me-1 text-info" style="color: var(--as-teal-600) !important;"></i>Visualisasi Preprocessing OpenCV</span>
                            <span class="small text-muted" id="debugMetricsText">-</span>
                        </div>
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="border rounded-2 p-1 bg-light">
                                    <img src="" alt="Grayscale" id="dbgGrayImg" class="img-fluid rounded-1" style="max-height: 76px;">
                                    <div class="text-muted" style="font-size: 0.7rem;">1. Grayscale</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded-2 p-1 bg-light">
                                    <img src="" alt="Normalisasi Latar" id="dbgNormImg" class="img-fluid rounded-1" style="max-height: 76px;">
                                    <div class="text-muted" style="font-size: 0.7rem;">2. Normalisasi</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded-2 p-1 bg-light">
                                    <img src="" alt="Input Model 100x100" id="dbgInputImg" class="img-fluid rounded-1" style="max-height: 76px;">
                                    <div class="text-muted" style="font-size: 0.7rem;">3. Input 100×100</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Arsitektur Integrasi Laravel -> Flask -> CNN --}}
        <div class="as-card p-4 mt-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-plug me-2 text-info" style="color: var(--as-teal-600) !important;"></i>Integrasi Backend Laravel &rarr; Python Flask (OpenCV + CNN)</h6>
                <code class="small px-2 py-1 rounded bg-light border">Proxy: {{ $cvConfig['predictUrl'] }} &rarr; {{ $cvConfig['flaskApiUrl'] }}</code>
            </div>
            <p class="small text-muted mb-0">
                Laravel mengirim berkas citra ke endpoint Flask <code>POST /api/predict</code>, OpenCV menormalisasi gambar menjadi input <code>100×100×1</code> yang identik dengan tahap training, dan model CNN TensorFlow/Keras mengembalikan prediksi kelas, probabilitas softmax, serta visualisasi preprocessing.
            </p>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    window.AKSARA_CHARACTERS = @json($characters);
    window.AKSARA_SCAN_CONFIG = @json($cvConfig);
</script>
<script src="{{ asset('js/scan.js') }}"></script>
@endpush
