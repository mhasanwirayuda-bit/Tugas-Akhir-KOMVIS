@extends('layouts.app')

@section('title', 'Belajar Aksara Lampung — AksaraScan')

@section('content')
<section class="as-page-header">
    <div class="container position-relative z-1">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <span class="as-pill-badge as-pill-badge-dark mb-3">
                    <i class="bi bi-book-half"></i>Katalog Edukasi · 20 Karakter Dasar
                </span>
                <h1 class="fw-bold mb-2">Belajar <em>Kelabai Surat</em> Aksara Lampung</h1>
                <p class="mb-0 text-light opacity-75" style="max-width: 680px;">
                    Pelajari 20 induk huruf Aksara Lampung lengkap dengan bentuk visual asli dari dataset ({{ number_format($totalDatasetImages, 0, ',', '.') }} citra PNG), cara membaca, pengelompokan fonetik, dan contoh kosakata.
                </p>
            </div>
            <div>
                <a href="{{ route('kuis') }}" class="btn btn-as-primary">
                    <i class="bi bi-patch-question me-1"></i>Uji di Kuis
                </a>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        {{-- Search & Filter Controls --}}
        <div class="as-card p-3 p-md-4 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="search"
                               class="form-control border-start-0 ps-0 shadow-none"
                               id="belajarSearchInput"
                               placeholder="Cari nama huruf (mis. Ka, Nga, Gha), kode, atau contoh kata..."
                               aria-label="Cari karakter Aksara Lampung">
                        <button class="btn btn-outline-secondary d-none" type="button" id="btnClearSearch" aria-label="Hapus pencarian">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="d-flex flex-wrap gap-2 justify-content-lg-end" id="belajarFilterGroup">
                        @foreach($groups as $group)
                            <button type="button"
                                    class="as-filter-btn {{ $loop->first ? 'active' : '' }}"
                                    data-filter="{{ $group['slug'] }}">
                                {{ $group['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top small text-muted">
                <span>Menampilkan <strong id="belajarVisibleCount">{{ count($characters) }}</strong> dari {{ count($characters) }} karakter dasar.</span>
                <span><i class="bi bi-info-circle me-1 text-info" style="color: var(--as-teal-600) !important;"></i>Klik <strong>Lihat Detail</strong> pada kartu untuk informasi lengkap.</span>
            </div>
        </div>

        {{-- Empty Search State --}}
        <div class="as-card p-5 text-center d-none" id="belajarEmptyState">
            <div class="as-icon-box rounded-circle mx-auto mb-3">
                <i class="bi bi-search"></i>
            </div>
            <h5 class="fw-bold mb-1">Karakter Tidak Ditemukan</h5>
            <p class="text-muted small mb-3">Tidak ada induk huruf yang cocok dengan kata kunci atau filter yang dipilih.</p>
            <button type="button" class="btn btn-as-navy btn-sm px-4" id="btnResetBelajarFilter">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Tampilkan Semua 20 Karakter
            </button>
        </div>

        {{-- 20 Character Cards Grid --}}
        <div class="row g-4" id="belajarGrid">
            @foreach($characters as $char)
                <div class="col-sm-6 col-md-4 col-lg-3 belajar-card-col"
                     data-name="{{ strtolower($char['name']) }}"
                     data-code="{{ strtolower($char['code']) }}"
                     data-reading="{{ strtolower($char['reading']) }}"
                     data-example="{{ strtolower($char['example_word']) }}"
                     data-group="{{ $char['group_slug'] }}"
                     data-id="{{ $char['id'] }}">
                    <div class="as-card as-card-hover p-3 h-100 d-flex flex-column">
                        <div class="aksara-specimen mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="aksara-specimen-code">{{ $char['code'] }}</span>
                                <span class="badge bg-white bg-opacity-10 text-light fw-normal" style="font-size: 0.65rem;">#{{ $char['order'] }}</span>
                            </div>
                            <div class="aksara-glyph-frame">
                                <img src="{{ asset($char['image_path']) }}" alt="Bentuk Aksara Lampung {{ $char['name'] }}" loading="lazy">
                            </div>
                            <span class="aksara-specimen-placeholder-tag">{{ $char['dataset_count'] }} citra dataset</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h5 class="fw-bold mb-0">Huruf "{{ $char['name'] }}"</h5>
                            <span class="badge rounded-pill bg-info-subtle text-dark" style="font-size: 0.72rem;">{{ $char['phonetic'] }}</span>
                        </div>

                        <div class="small text-muted mb-2">
                            <i class="bi bi-volume-up me-1 text-primary"></i>{{ $char['reading'] }}
                        </div>

                        <div class="small text-muted mb-3">
                            <span class="badge bg-light text-secondary border fw-normal">{{ $char['group'] }}</span>
                        </div>

                        <div class="mt-auto">
                            <button type="button"
                                    class="btn btn-as-soft w-100 btn-sm py-2 btn-detail-aksara"
                                    data-char-id="{{ $char['id'] }}">
                                <i class="bi bi-eye me-1"></i>Lihat Detail
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Modal Detail Karakter --}}
<div class="modal fade" id="aksaraDetailModal" tabindex="-1" aria-labelledby="aksaraDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #0b1c36 0%, #163868 100%);">
                <div>
                    <div class="small text-info" id="modalCharCode" style="color: #5eead4 !important;">KL-01 · Urutan #1</div>
                    <h4 class="modal-title fw-bold mb-0" id="aksaraDetailModalLabel">Huruf "Ka"</h4>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5">
                        <div class="aksara-specimen aksara-specimen-lg">
                            <div class="aksara-specimen-code" id="modalSpecimenCode">KL-01</div>
                            <div class="aksara-glyph-frame aksara-glyph-frame-lg">
                                <img src="{{ asset('images/aksara/ka.png') }}" alt="Gambar Aksara Lampung" id="modalSpecimenImage">
                            </div>
                            <div class="fw-bold fs-4 text-white" id="modalSpecimenName">Ka</div>
                            <div class="small text-light opacity-75 mb-2" id="modalSpecimenPhonetic">/ka/</div>
                            <span class="aksara-specimen-placeholder-tag" id="modalSpecimenCount">249 citra dataset</span>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <span class="as-pill-badge mb-2" id="modalCharGroup">Velar & Nasal</span>
                        <h5 class="fw-bold mb-2">Informasi Karakter</h5>
                        <p class="text-muted small mb-3" id="modalCharDesc">-</p>

                        <div class="p-3 rounded-3 bg-light border d-grid gap-2 small mb-3">
                            <div>
                                <span class="text-muted">Cara Membaca:</span>
                                <strong class="ms-1" id="modalCharReading">-</strong>
                            </div>
                            <div>
                                <span class="text-muted">Contoh Kata Lampung:</span>
                                <strong class="ms-1" id="modalCharExample">-</strong>
                            </div>
                            <div class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                <span id="modalCharNote">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0 bg-light px-4 py-3">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <a href="{{ route('scan') }}" class="btn btn-as-primary">
                    <i class="bi bi-qr-code-scan me-1"></i>Coba Scan Aksara
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.AKSARA_CHARACTERS = @json($characters);
</script>
<script src="{{ asset('js/belajar.js') }}"></script>
@endpush
