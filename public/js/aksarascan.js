/**
 * AksaraScan Global Utilities
 * Mengelola sticky navbar effect & sinkronisasi badge Riwayat Scan (localStorage).
 */
(function () {
    'use strict';

    const HISTORY_KEY = 'aksarascan_history_v1';

    window.AksaraStorage = {
        key: HISTORY_KEY,

        getHistory() {
            try {
                const raw = localStorage.getItem(HISTORY_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (err) {
                console.warn('Gagal membaca localStorage:', err);
                return [];
            }
        },

        saveItem(item) {
            const list = this.getHistory();
            list.unshift(item);
            // Batasi maksimal 25 riwayat agar kapasitas localStorage tetap aman
            const trimmed = list.slice(0, 25);
            try {
                localStorage.setItem(HISTORY_KEY, JSON.stringify(trimmed));
            } catch (err) {
                // Jika kuota penuh karena thumbnail gambar, pangkas item lama
                const smaller = trimmed.slice(0, 8);
                localStorage.setItem(HISTORY_KEY, JSON.stringify(smaller));
            }
            this.updateNavBadge();
            return trimmed;
        },

        deleteItem(id) {
            const filtered = this.getHistory().filter((entry) => entry.id !== id);
            localStorage.setItem(HISTORY_KEY, JSON.stringify(filtered));
            this.updateNavBadge();
            return filtered;
        },

        clearAll() {
            localStorage.removeItem(HISTORY_KEY);
            this.updateNavBadge();
        },

        updateNavBadge() {
            const badge = document.getElementById('navHistoryCount');
            if (!badge) return;
            const count = this.getHistory().length;
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.remove('d-none');
            } else {
                badge.classList.add('d-none');
            }
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        const navbar = document.getElementById('mainNavbar');
        if (navbar) {
            const onScroll = () => {
                navbar.classList.toggle('scrolled', window.scrollY > 12);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        }
        window.AksaraStorage.updateNavBadge();
    });
})();
