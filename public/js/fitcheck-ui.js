/* ==========================================================================
   Virtual FitCheck — Global Interactive UI Engine
   - Light / Dark Theme Switcher (persisted in localStorage)
   - Interactive Before–After Comparison Sliders & Lightbox Modal
   - Password Visibility Toggle
   - Instant Client-Side Search Filter
   ========================================================================== */

(function () {
    const THEME_KEY = 'fitcheck_theme';
    const root = document.documentElement;

    function applyTheme(theme) {
        root.setAttribute('data-bs-theme', theme);
        document.querySelectorAll('[data-theme-icon]').forEach((icon) => {
            icon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
        });
    }

    const saved = localStorage.getItem(THEME_KEY) || 'light';
    applyTheme(saved);

    document.addEventListener('DOMContentLoaded', () => {
        applyTheme(localStorage.getItem(THEME_KEY) || 'light');

        // 1. Toggle Light / Dark Theme
        document.querySelectorAll('[data-toggle-theme]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                localStorage.setItem(THEME_KEY, next);
                applyTheme(next);
            });
        });

        // 2. Password Visibility Toggle
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.getAttribute('data-toggle-password'));
                if (!target) return;
                const show = target.type === 'password';
                target.type = show ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });

        // 3. Bind Interactive Before–After Sliders
        window.FitCheckBindBA = function (wrapEl) {
            if (!wrapEl || wrapEl.dataset.baBound === '1') return () => {};
            wrapEl.dataset.baBound = '1';

            const afterLayer = wrapEl.querySelector('.fc-ba-after-layer');
            const line = wrapEl.querySelector('.fc-ba-line');
            const range = wrapEl.parentElement ? wrapEl.parentElement.querySelector('.fc-ba-range') : null;

            function setSplit(pct) {
                const val = Math.max(0, Math.min(100, Number(pct)));
                if (afterLayer) afterLayer.style.clipPath = `inset(0 0 0 ${val}%)`;
                if (line) line.style.left = `${val}%`;
                if (range) range.value = val;
            }

            if (range) {
                range.addEventListener('input', () => setSplit(range.value));
            }

            let dragging = false;
            function updateFromX(clientX) {
                const rect = wrapEl.getBoundingClientRect();
                if (rect.width <= 0) return;
                setSplit(((clientX - rect.left) / rect.width) * 100);
            }

            wrapEl.addEventListener('pointerdown', (e) => {
                dragging = true;
                wrapEl.setPointerCapture(e.pointerId);
                updateFromX(e.clientX);
            });
            wrapEl.addEventListener('pointermove', (e) => {
                if (dragging) updateFromX(e.clientX);
            });
            wrapEl.addEventListener('pointerup', () => { dragging = false; });
            wrapEl.addEventListener('pointercancel', () => { dragging = false; });

            setSplit(50);
            return setSplit;
        };

        document.querySelectorAll('.fc-ba-wrap').forEach((el) => {
            el._setSplit = window.FitCheckBindBA(el);
        });

        // 4. Global Before–After Lightbox Modal
        const baModalEl = document.getElementById('fcGlobalBaModal');
        const baModal = baModalEl ? new bootstrap.Modal(baModalEl) : null;
        const baWrap = document.getElementById('fcModalBaWrap');

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-open-ba]');
            if (!trigger || !baModal) return;

            document.getElementById('fcModalBaBefore').src = trigger.getAttribute('data-before') || '';
            document.getElementById('fcModalBaAfter').src = trigger.getAttribute('data-after') || '';
            document.getElementById('fcModalBaTitle').textContent = trigger.getAttribute('data-title') || 'Perbandingan Before–After';
            document.getElementById('fcModalBaSub').textContent = trigger.getAttribute('data-sub') || '';
            const dlBtn = document.getElementById('fcModalBaDownload');
            if (dlBtn) dlBtn.href = trigger.getAttribute('data-after') || '#';

            if (baWrap && typeof baWrap._setSplit === 'function') {
                baWrap._setSplit(50);
            }
            baModal.show();
        });

        // 5. Global Image Zoom Modal
        const imgModalEl = document.getElementById('fcGlobalImgModal');
        const imgModal = imgModalEl ? new bootstrap.Modal(imgModalEl) : null;

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-zoom-img]');
            if (!trigger || !imgModal) return;
            document.getElementById('fcZoomImgEl').src = trigger.getAttribute('data-zoom-img') || '';
            document.getElementById('fcZoomImgTitle').textContent = trigger.getAttribute('data-zoom-title') || 'Pratinjau Gambar';
            imgModal.show();
        });

        // 6. Instant Live Client-Side Search
        document.querySelectorAll('[data-live-search]').forEach((input) => {
            const selector = input.getAttribute('data-live-search');
            const emptyId = input.getAttribute('data-live-empty');
            const emptyEl = emptyId ? document.getElementById(emptyId) : null;

            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                let visibleCount = 0;
                document.querySelectorAll(selector).forEach((item) => {
                    const text = (item.getAttribute('data-search-text') || item.textContent || '').toLowerCase();
                    const match = q === '' || text.includes(q);
                    item.classList.toggle('d-none', !match);
                    if (match) visibleCount++;
                });
                if (emptyEl) {
                    emptyEl.classList.toggle('d-none', visibleCount > 0);
                }
            });
        });

        // 7. Drag-over visual state for Dropzones
        document.querySelectorAll('.fc-dropzone').forEach((zone) => {
            ['dragenter', 'dragover'].forEach((evt) => {
                zone.addEventListener(evt, () => zone.classList.add('is-dragover'));
            });
            ['dragleave', 'drop'].forEach((evt) => {
                zone.addEventListener(evt, () => zone.classList.remove('is-dragover'));
            });
        });
    });
})();
