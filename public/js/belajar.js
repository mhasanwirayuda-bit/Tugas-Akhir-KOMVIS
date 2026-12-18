/**
 * AksaraScan — Modul Halaman Belajar Aksara
 * Menangani pencarian real-time, filter kategori fonetik, query parameter ?q=,
 * serta modal detail 20 induk huruf Kelabai Surat.
 */
(function () {
    'use strict';

    const characters = Array.isArray(window.AKSARA_CHARACTERS) ? window.AKSARA_CHARACTERS : [];

    const searchInput = document.getElementById('belajarSearchInput');
    const btnClearSearch = document.getElementById('btnClearSearch');
    const filterButtons = document.querySelectorAll('#belajarFilterGroup .as-filter-btn');
    const cards = document.querySelectorAll('.belajar-card-col');
    const visibleCountEl = document.getElementById('belajarVisibleCount');
    const emptyState = document.getElementById('belajarEmptyState');
    const btnResetFilter = document.getElementById('btnResetBelajarFilter');

    const modalEl = document.getElementById('aksaraDetailModal');
    const detailModal = modalEl ? new bootstrap.Modal(modalEl) : null;

    let activeGroup = 'all';

    function applyFilter() {
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        if (btnClearSearch) {
            btnClearSearch.classList.toggle('d-none', keyword.length === 0);
        }

        let visibleCount = 0;

        cards.forEach((col) => {
            const name = col.getAttribute('data-name') || '';
            const code = col.getAttribute('data-code') || '';
            const reading = col.getAttribute('data-reading') || '';
            const example = col.getAttribute('data-example') || '';
            const group = col.getAttribute('data-group') || '';

            const matchesGroup = activeGroup === 'all' || group === activeGroup;
            const matchesKeyword =
                keyword === '' ||
                name.includes(keyword) ||
                code.includes(keyword) ||
                reading.includes(keyword) ||
                example.includes(keyword);

            const isVisible = matchesGroup && matchesKeyword;
            col.classList.toggle('d-none', !isVisible);
            if (isVisible) visibleCount += 1;
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visibleCount);
        }
        if (emptyState) {
            emptyState.classList.toggle('d-none', visibleCount > 0);
        }
    }

    function openCharacterDetail(charId) {
        const char = characters.find((c) => Number(c.id) === Number(charId));
        if (!char || !detailModal) return;

        document.getElementById('modalCharCode').textContent = `${char.code} · Urutan #${char.order}`;
        document.getElementById('modalSpecimenCode').textContent = char.code;
        document.getElementById('modalSpecimenImage').src = `/${char.image_path}`;
        document.getElementById('modalSpecimenImage').alt = `Bentuk Aksara Lampung ${char.name}`;
        document.getElementById('modalSpecimenName').textContent = char.name;
        document.getElementById('modalSpecimenPhonetic').textContent = char.phonetic;
        document.getElementById('modalSpecimenCount').textContent = `${char.dataset_count} citra dataset`;
        document.getElementById('aksaraDetailModalLabel').textContent = `Huruf "${char.name}"`;
        document.getElementById('modalCharGroup').textContent = char.group;
        document.getElementById('modalCharDesc').textContent = char.description;
        document.getElementById('modalCharReading').textContent = char.reading;
        document.getElementById('modalCharExample').textContent = char.example_word;
        document.getElementById('modalCharNote').textContent = char.note;

        detailModal.show();
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }

    if (btnClearSearch) {
        btnClearSearch.addEventListener('click', () => {
            searchInput.value = '';
            applyFilter();
            searchInput.focus();
        });
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            filterButtons.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            activeGroup = btn.getAttribute('data-filter') || 'all';
            applyFilter();
        });
    });

    if (btnResetFilter) {
        btnResetFilter.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            activeGroup = 'all';
            filterButtons.forEach((b) => {
                b.classList.toggle('active', b.getAttribute('data-filter') === 'all');
            });
            applyFilter();
        });
    }

    document.addEventListener('click', (e) => {
        const detailBtn = e.target.closest('.btn-detail-aksara');
        if (!detailBtn) return;
        const id = detailBtn.getAttribute('data-char-id');
        if (id) openCharacterDetail(id);
    });

    // Terapkan query parameter ?q= bila datang dari halaman Scan atau Riwayat
    document.addEventListener('DOMContentLoaded', () => {
        const params = new URLSearchParams(window.location.search);
        const query = params.get('q');
        if (query && searchInput) {
            searchInput.value = query;
            applyFilter();
        }
    });
})();
