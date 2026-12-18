@extends('layouts.app')

@section('title', 'Riwayat Scan — AksaraScan')

@section('content')
<section class="as-page-header">
    <div class="container position-relative z-1">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <span class="as-pill-badge as-pill-badge-dark mb-3">
                    <i class="bi bi-clock-history"></i>Penyimpanan Sementara (localStorage)
                </span>
                <h1 class="fw-bold mb-2">Riwayat Scan Aksara</h1>
                <p class="mb-0 text-light opacity-75" style="max-width: 640px;">
                    Daftar citra yang pernah dipindai beserta hasil prediksi simulasi dan waktu pemindaian. Data tersimpan lokal di browser Anda sebelum integrasi basis data MySQL.
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('scan') }}" class="btn btn-as-primary">
                    <i class="bi bi-plus-circle me-1"></i>Scan Baru
                </a>
                <button type="button" class="btn btn-outline-danger text-white border-danger-subtle d-none" id="btnClearAllHistory" data-bs-toggle="modal" data-bs-target="#confirmClearModal">
                    <i class="bi bi-trash3 me-1"></i>Hapus Semua
                </button>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="small text-muted">
                Menampilkan <strong id="historyTotalCount">0</strong> riwayat pemindaian lokal.
            </div>
            <span class="badge bg-info-subtle text-dark px-3 py-2 rounded-pill">
                <i class="bi bi-hdd me-1"></i>Penyimpanan Browser (Non-Database)
            </span>
        </div>

        {{-- Empty State --}}
        <div class="as-card p-5 text-center d-none" id="historyEmptyState">
            <div class="as-icon-box rounded-circle mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.9rem;">
                <i class="bi bi-inbox"></i>
            </div>
            <h4 class="fw-bold mb-2">Belum Ada Riwayat Pemindaian</h4>
            <p class="text-muted mx-auto mb-4" style="max-width: 440px;">
                Setiap kali Anda memindai gambar pada halaman <strong>Scan Aksara</strong>, hasil simulasi dan pratinjau gambar akan otomatis tercatat di sini.
            </p>
            <a href="{{ route('scan') }}" class="btn btn-as-primary px-4">
                <i class="bi bi-qr-code-scan me-2"></i>Mulai Scan Pertama
            </a>
        </div>

        {{-- History Cards Grid --}}
        <div class="row g-4" id="historyGrid"></div>
    </div>
</section>

{{-- Modal Konfirmasi Hapus Semua --}}
<div class="modal fade" id="confirmClearModal" tabindex="-1" aria-labelledby="confirmClearModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="confirmClearModalLabel">Hapus Semua Riwayat?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-muted small">
                Seluruh riwayat pemindaian yang tersimpan di <code>localStorage</code> browser ini akan dihapus secara permanen.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btnConfirmClearAll" data-bs-dismiss="modal">
                    <i class="bi bi-trash3 me-1"></i>Ya, Hapus Semua
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/riwayat.js') }}"></script>
@endpush
