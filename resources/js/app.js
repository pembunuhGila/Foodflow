import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Aktifkan stylesheet Google Fonts non-blocking tanpa inline onload (aman untuk CSP)
document.querySelectorAll('link[data-async-font]').forEach((link) => {
    link.setAttribute('media', 'all');
});

// Cegah scroll mouse mengubah angka input harga/stok secara tidak sengaja (mis. 13000 -> 12998)
document.addEventListener('wheel', () => {
    if (document.activeElement instanceof HTMLInputElement && document.activeElement.type === 'number') {
        document.activeElement.blur();
    }
}, { passive: true });

// Indikator progres navigasi instan & respons klik sidebar untuk seluruh halaman ERP
(() => {
    const bar = document.getElementById('ff-nav-progress');
    if (!bar) {
        return;
    }

    let trickleTimer = null;

    const resetBar = () => {
        if (trickleTimer) {
            clearInterval(trickleTimer);
            trickleTimer = null;
        }
        bar.style.opacity = '0';
        bar.style.width = '0%';
    };

    const startBar = () => {
        resetBar();
        let progress = 25;
        bar.style.opacity = '1';
        bar.style.width = `${progress}%`;

        trickleTimer = setInterval(() => {
            progress = Math.min(progress + (90 - progress) * 0.18, 90);
            bar.style.width = `${progress}%`;
        }, 160);
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target?.closest?.('a[href]');
        if (!link) {
            return;
        }

        const href = link.getAttribute('href') || '';
        if (
            href === '' ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            href.startsWith('mailto:') ||
            href.startsWith('tel:') ||
            link.hasAttribute('download') ||
            (link.getAttribute('target') && link.getAttribute('target') !== '_self')
        ) {
            return;
        }

        try {
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) {
                return;
            }
            if (url.pathname === window.location.pathname && url.search === window.location.search) {
                return;
            }
            if (url.pathname.includes('/export')) {
                return;
            }
        } catch {
            return;
        }

        if (link.closest('aside[aria-label="Navigasi utama"]')) {
            link.classList.add('opacity-75');
        }

        startBar();
    });

    window.addEventListener('pageshow', resetBar);
})();

// Filter pencarian ringan untuk dropdown <select data-searchable="..."> (tanpa library eksternal)
(() => {
    const enhanceSelect = (select) => {
        if (!(select instanceof HTMLSelectElement) || select.dataset.searchableInit === '1') {
            return;
        }
        select.dataset.searchableInit = '1';

        const input = document.createElement('input');
        input.type = 'search';
        input.placeholder = select.dataset.searchable || 'Ketik untuk filter pilihan...';
        input.autocomplete = 'off';
        input.setAttribute('aria-label', input.placeholder);
        input.className = 'mb-1.5 block w-full rounded-input border border-line bg-slate-50 px-3 py-1.5 text-xs text-ink placeholder:text-muted focus:border-primary focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary';

        const filterOptions = () => {
            const term = input.value.trim().toLowerCase();
            let firstMatch = null;
            let matchCount = 0;

            Array.from(select.options).forEach((opt) => {
                if (opt.value === '') {
                    opt.hidden = false;
                    return;
                }
                const matches = term === '' || opt.textContent.toLowerCase().includes(term);
                opt.hidden = !matches && !opt.selected;
                if (matches) {
                    matchCount++;
                    if (!firstMatch) {
                        firstMatch = opt;
                    }
                }
            });

            return { firstMatch, matchCount };
        };

        input.addEventListener('input', filterOptions);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const { firstMatch, matchCount } = filterOptions();
                if (matchCount === 1 && firstMatch) {
                    e.preventDefault();
                    select.value = firstMatch.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        });

        select.parentNode?.insertBefore(input, select);
    };

    const scan = (root = document) => {
        root.querySelectorAll?.('select[data-searchable]').forEach(enhanceSelect);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => scan());
    } else {
        scan();
    }

    const observer = new MutationObserver((mutations) => {
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (node instanceof HTMLElement) {
                    if (node.matches('select[data-searchable]')) {
                        enhanceSelect(node);
                    } else {
                        scan(node);
                    }
                }
            }
        }
    });

    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
    }
})();
