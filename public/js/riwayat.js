/**
 * AksaraScan — Modul Halaman Riwayat Scan (localStorage)
 */
(function () {
    'use strict';

    const grid = document.getElementById('historyGrid');
    const emptyState = document.getElementById('historyEmptyState');
    const totalCountEl = document.getElementById('historyTotalCount');
    const btnClearAll = document.getElementById('btnClearAllHistory');
    const btnConfirmClearAll = document.getElementById('btnConfirmClearAll');

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDateTime(isoString) {
        try {
            const date = new Date(isoString);
            return new Intl.DateTimeFormat('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }).format(date);
        } catch (err) {
            return isoString;
        }
    }

    function renderHistory() {
        const items = window.AksaraStorage ? window.AksaraStorage.getHistory() : [];
        totalCountEl.textContent = String(items.length);

        if (items.length === 0) {
            grid.innerHTML = '';
            emptyState.classList.remove('d-none');
            btnClearAll.classList.add('d-none');
            return;
        }

        emptyState.classList.add('d-none');
        btnClearAll.classList.remove('d-none');

        grid.innerHTML = items.map((item) => {
            const conf = Number(item.confidence || 0);
            const charName = escapeHtml(item.characterName || '-');
            const charCode = escapeHtml(item.characterCode || '');
            const reading = escapeHtml(item.reading || '');
            const mode = escapeHtml(item.mode || 'Simulasi Dummy');
            const fileName = escapeHtml(item.fileName || 'gambar.png');
            const dateLabel = escapeHtml(formatDateTime(item.createdAt));

            return `
                <div class="col-md-6 col-lg-4">
                    <div class="as-card as-card-hover p-3 h-100 d-flex flex-column">
                        <div class="position-relative mb-3">
                            <img src="${item.imageDataUrl}" alt="Gambar scan ${charName}" class="as-history-thumb">
                            <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2">
                                ${mode}
                            </span>
                            <span class="badge bg-info text-dark fw-bold position-absolute top-0 end-0 m-2">
                                ${conf}%
                            </span>
                        </div>

                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <h5 class="fw-bold mb-0">Huruf "${charName}"</h5>
                                <small class="text-muted">${charCode} · ${reading}</small>
                            </div>
                        </div>

                        <div class="as-progress my-2" style="height: 8px;">
                            <div class="as-progress-bar h-100" style="width: ${conf}%;"></div>
                        </div>

                        <div class="small text-muted mb-3">
                            <div><i class="bi bi-file-earmark-image me-1"></i>${fileName}</div>
                            <div><i class="bi bi-calendar3 me-1"></i>${dateLabel}</div>
                        </div>

                        <div class="mt-auto d-flex gap-2">
                            <a href="/belajar?q=${encodeURIComponent(item.characterName || '')}" class="btn btn-as-soft btn-sm flex-grow-1">
                                <i class="bi bi-book me-1"></i>Pelajari
                            </a>
                            <button type="button" class="btn btn-outline-danger btn-sm px-3" data-delete-id="${escapeHtml(item.id)}" aria-label="Hapus riwayat ${charName}">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    if (grid) {
        grid.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-delete-id]');
            if (!btn) return;
            const id = btn.getAttribute('data-delete-id');
            if (id && window.AksaraStorage) {
                window.AksaraStorage.deleteItem(id);
                renderHistory();
            }
        });
    }

    if (btnConfirmClearAll) {
        btnConfirmClearAll.addEventListener('click', () => {
            if (window.AksaraStorage) {
                window.AksaraStorage.clearAll();
                renderHistory();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', renderHistory);
})();
