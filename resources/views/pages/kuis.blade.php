@extends('layouts.app')

@section('title', 'Kuis Aksara Lampung — AksaraScan')

@section('content')
<section class="as-page-header">
    <div class="container position-relative z-1">
        <span class="as-pill-badge as-pill-badge-dark mb-3">
            <i class="bi bi-patch-question"></i>Evaluasi Interaktif
        </span>
        <h1 class="fw-bold mb-2">Kuis Aksara Lampung</h1>
        <p class="mb-0 text-light opacity-75" style="max-width: 660px;">
            Uji penguasaan 20 induk huruf (<em>Kelabai Surat</em>) Aksara Lampung melalui kuis pilihan ganda interaktif berbasis JavaScript tanpa database.
        </p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8">

                {{-- 1. LAYAR PEMBUKA KUIS --}}
                <div class="as-card p-4 p-md-5 text-center" id="quizStartScreen">
                    <div class="as-icon-box rounded-circle mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2rem;">
                        <i class="bi bi-trophy"></i>
                    </div>
                    <h3 class="fw-bold mb-2">Siap Menguji Pengetahuan Aksara Lampung?</h3>
                    <p class="text-muted mx-auto mb-4" style="max-width: 520px;">
                        Setiap soal menampilkan gambar karakter Aksara Lampung asli dari dataset. Pilih satu dari 4 jawaban yang paling tepat.
                    </p>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase text-muted d-block mb-2">Pilih Jumlah Soal</label>
                        <div class="btn-group" role="group" aria-label="Pilihan jumlah soal kuis">
                            <input type="radio" class="btn-check" name="quizCount" id="qCount5" value="5" autocomplete="off">
                            <label class="btn btn-outline-primary px-4" for="qCount5">5 Soal</label>

                            <input type="radio" class="btn-check" name="quizCount" id="qCount10" value="10" autocomplete="off" checked>
                            <label class="btn btn-outline-primary px-4" for="qCount10">10 Soal</label>

                            <input type="radio" class="btn-check" name="quizCount" id="qCount20" value="20" autocomplete="off">
                            <label class="btn btn-outline-primary px-4" for="qCount20">20 Soal</label>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <button type="button" class="btn btn-as-primary btn-lg px-5" id="btnStartQuiz">
                            <i class="bi bi-play-fill me-1"></i>Mulai Kuis
                        </button>
                        <a href="{{ route('belajar') }}" class="btn btn-as-soft btn-lg px-4">
                            <i class="bi bi-book me-1"></i>Pelajari Materi Dulu
                        </a>
                    </div>
                </div>

                {{-- 2. LAYAR PERMAINAN KUIS --}}
                <div class="as-card p-4 p-md-5 d-none" id="quizPlayScreen">
                    {{-- Progress Header --}}
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <span class="fw-bold text-dark" id="quizProgressText">Soal 1 dari 10</span>
                        <span class="badge rounded-pill bg-info-subtle text-dark px-3 py-2 fs-6" id="quizLiveScore">
                            Skor: 0
                        </span>
                    </div>

                    <div class="as-progress mb-4">
                        <div class="as-progress-bar h-100" id="quizProgressBar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>

                    {{-- Soal & Gambar Karakter --}}
                    <div class="row g-4 align-items-center mb-4">
                        <div class="col-md-5 text-center">
                            <div class="p-4 rounded-4 border bg-white shadow-sm d-flex flex-column align-items-center justify-content-center" style="min-height: 220px;">
                                <img src="" alt="Gambar karakter kuis Aksara Lampung" id="quizCharacterImage" class="img-fluid" style="width: 150px; height: 150px; object-fit: contain;">
                                <span class="badge bg-light text-muted border mt-3">Citra Dataset Aksara Lampung</span>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <span class="as-pill-badge mb-2" id="quizCategoryBadge">Identifikasi Karakter</span>
                            <h4 class="fw-bold mb-2" id="quizQuestionText">-</h4>
                            <p class="small text-muted mb-0" id="quizQuestionHint">-</p>
                        </div>
                    </div>

                    {{-- 4 Pilihan Jawaban --}}
                    <div class="d-grid gap-2 mb-4" id="quizOptionsContainer"></div>

                    {{-- Feedback Jawaban & Tombol Lanjut --}}
                    <div class="alert border-0 rounded-3 d-none mb-0" id="quizFeedbackBox">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <div class="fw-bold" id="quizFeedbackTitle">-</div>
                                <div class="small" id="quizFeedbackDesc">-</div>
                            </div>
                            <button type="button" class="btn btn-as-navy px-4" id="btnNextQuestion">
                                Lanjut <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- 3. LAYAR HASIL KUIS --}}
                <div class="as-card p-4 p-md-5 d-none" id="quizResultScreen">
                    <div class="text-center mb-4">
                        <div class="as-icon-box rounded-circle mx-auto mb-3" style="width: 76px; height: 76px; font-size: 2.1rem;">
                            <i class="bi bi-award-fill" id="resultAwardIcon"></i>
                        </div>
                        <span class="as-pill-badge mb-2" id="resultPredicateBadge">Selesai</span>
                        <h2 class="fw-bold mb-1">Skor Akhir: <span id="resultScoreValue" style="color: var(--as-teal-600);">0</span> / 100</h2>
                        <p class="text-muted mb-0" id="resultSummaryText">-</p>
                    </div>

                    <div class="row g-3 mb-4 text-center">
                        <div class="col-4">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="font-display fw-bold fs-4 text-dark" id="resultTotalCount">0</div>
                                <div class="small text-muted">Total Soal</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle">
                                <div class="font-display fw-bold fs-4 text-success" id="resultCorrectCount">0</div>
                                <div class="small text-success">Benar</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle">
                                <div class="font-display fw-bold fs-4 text-danger" id="resultWrongCount">0</div>
                                <div class="small text-danger">Salah</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-list-check me-2 text-primary"></i>Ringkasan Jawaban</h6>
                        <div class="d-grid gap-2" id="quizReviewList" style="max-height: 300px; overflow-y: auto;"></div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <button type="button" class="btn btn-as-primary px-4 py-2" id="btnRetryQuiz">
                            <i class="bi bi-arrow-repeat me-1"></i>Ulangi Kuis
                        </button>
                        <a href="{{ route('belajar') }}" class="btn btn-as-soft px-4 py-2">
                            <i class="bi bi-book me-1"></i>Kembali ke Materi Belajar
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    window.AKSARA_CHARACTERS = @json($characters);
</script>
<script src="{{ asset('js/kuis.js') }}"></script>
@endpush
