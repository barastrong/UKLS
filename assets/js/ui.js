(() => {
    const root = document.documentElement;
    const themeToggle = document.querySelector('[data-theme-toggle]');
    if (themeToggle) {
        const syncTheme = () => {
            const dark = root.dataset.theme === 'dark';
            const label = dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
            themeToggle.setAttribute('aria-label', label);
            themeToggle.title = label;
        };
        themeToggle.hidden = false;
        syncTheme();
        themeToggle.addEventListener('click', () => {
            root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            try {
                localStorage.setItem('ukls-theme', root.dataset.theme);
            } catch (error) {}
            syncTheme();
        });
    }

    const manifest = document.querySelector('link[rel="manifest"]');
    if (manifest && 'serviceWorker' in navigator) {
        const hadController = Boolean(navigator.serviceWorker.controller);
        let refreshing = false;
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (!hadController || refreshing) return;
            refreshing = true;
            location.reload();
        });
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(new URL('sw.js', manifest.href)).catch(() => {});
        });
    }

    if (document.body) {
        const loader = document.createElement('div');
        loader.className = 'pager-loader';
        loader.setAttribute('aria-hidden', 'true');
        loader.innerHTML = '<span class="pager-loader__bar"></span>'
            + '<div class="pager-loader__inner">'
            + '<span class="pager-loader__line pager-loader__line--title" style="--w: 34%"></span>'
            + '<span class="pager-loader__line" style="--w: 58%"></span>'
            + '<div class="pager-loader__grid">'
            + '<span class="pager-loader__card"></span>'
            + '<span class="pager-loader__card"></span>'
            + '<span class="pager-loader__card"></span>'
            + '</div></div>';
        document.body.appendChild(loader);
        const startLoading = () => document.body.classList.add('is-loading');
        document.addEventListener('click', (event) => {
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if ((link.target && link.target !== '_self') || link.hasAttribute('download')) return;
            const href = link.getAttribute('href') || '';
            if (href === '' || href.startsWith('#') || /^(?:javascript|mailto|tel):/i.test(href)) return;
            const target = new URL(link.href, location.href);
            if (target.origin !== location.origin || target.href === location.href) return;
            startLoading();
        });
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
            if ((form.getAttribute('method') || 'get').toLowerCase() === 'dialog') return;
            if (form.target && form.target !== '_self') return;
            startLoading();
        });
        window.addEventListener('pageshow', () => document.body.classList.remove('is-loading'));
    }

    document.querySelectorAll('.data-table').forEach((table) => {
        const headers = Array.from(table.tHead?.rows[0]?.cells || []).map((cell) => cell.textContent.trim());
        if (headers.length === 0) return;
        table.querySelectorAll('tbody tr').forEach((row) => {
            Array.from(row.cells).forEach((cell, index) => {
                if (cell.colSpan === 1 && headers[index]) cell.dataset.label = headers[index];
            });
        });
    });

    const normalize = (value) => String(value ?? '')
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('id-ID')
        .replace(/\s+/g, ' ')
        .trim();

    document.querySelectorAll('[data-catalog-tools]').forEach((tools) => {
        const scope = tools.closest('main') || document;
        const search = tools.querySelector('[data-catalog-search]');
        const rating = tools.querySelector('[data-catalog-rating]');
        const sort = tools.querySelector('[data-catalog-sort]');
        const grid = scope.querySelector('[data-catalog-grid]');
        if (!search || !rating || !sort || !grid) return;

        const items = Array.from(grid.querySelectorAll('[data-catalog-item]'));
        if (items.length === 0) return;

        const count = scope.querySelector('[data-catalog-count]');
        const empty = scope.querySelector('[data-catalog-empty]');
        const total = items.length;
        const originalOrder = new Map(items.map((item, index) => [item, index]));
        const number = (item, key) => Number(item.dataset[key] || 0);

        const compare = (a, b) => {
            switch (sort.value) {
                case 'price-asc':
                    return number(a, 'price') - number(b, 'price');
                case 'price-desc':
                    return number(b, 'price') - number(a, 'price');
                case 'rating-desc':
                    return number(b, 'rating') - number(a, 'rating')
                        || number(b, 'ratingCount') - number(a, 'ratingCount');
                case 'name-asc':
                    return String(a.dataset.name || '').localeCompare(String(b.dataset.name || ''), 'id', { sensitivity: 'base' });
                default:
                    return 0;
            }
        };

        const matches = (item, query, ratingValue) => {
            const itemCount = number(item, 'ratingCount');
            const itemRating = number(item, 'rating');
            const ratingMatch = ratingValue === 'all'
                || (ratingValue === 'rated' && itemCount > 0)
                || (ratingValue === 'unrated' && itemCount === 0)
                || (ratingValue === 'good' && itemCount > 0 && itemRating >= 4);
            if (!ratingMatch) return false;
            if (query === '') return true;
            return normalize(item.dataset.name).includes(query) || normalize(item.dataset.desc).includes(query);
        };

        const apply = () => {
            const query = normalize(search.value);
            const ratingValue = rating.value || 'all';
            const sorted = items.slice().sort((a, b) => compare(a, b) || originalOrder.get(a) - originalOrder.get(b));
            let visible = 0;

            sorted.forEach((item) => {
                const show = matches(item, query, ratingValue);
                item.hidden = !show;
                grid.appendChild(item);
                if (show) visible++;
            });

            grid.hidden = visible === 0;
            if (empty) empty.hidden = visible !== 0;
            if (count) {
                const filtered = query !== '' || ratingValue !== 'all';
                count.textContent = filtered ? `${visible} dari ${total} judul` : `${total} judul tersedia`;
            }
        };

        const reset = () => {
            search.value = '';
            rating.value = 'all';
            sort.value = 'default';
            apply();
            search.focus();
        };

        search.addEventListener('input', apply);
        rating.addEventListener('change', apply);
        sort.addEventListener('change', apply);
        scope.querySelectorAll('[data-catalog-reset]').forEach((button) => button.addEventListener('click', reset));

        tools.hidden = false;
        apply();
    });

    document.querySelectorAll('[data-lightbox]').forEach((dialog) => {
        const trigger = document.querySelector('[data-lightbox-trigger]');
        const image = dialog.querySelector('[data-lightbox-image]');
        if (!trigger || !image || typeof dialog.showModal !== 'function') return;

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            image.src = trigger.dataset.lightboxSrc || trigger.href;
            image.alt = trigger.dataset.lightboxAlt || '';
            dialog.showModal();
        });

        dialog.querySelectorAll('[data-lightbox-close]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', () => trigger.focus());
    });

    const createPager = (table, wrap, unit) => {
        const card = table.closest('.table-card') || wrap.parentElement || wrap;
        const nav = document.createElement('nav');
        nav.className = 'table-pagination';
        nav.hidden = true;
        nav.setAttribute('aria-label', 'Navigasi halaman tabel');

        const prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'btn btn--ghost btn--sm';
        prev.textContent = 'Sebelumnya';

        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'btn btn--ghost btn--sm';
        next.textContent = 'Berikutnya';

        const status = document.createElement('span');
        status.className = 'table-pagination__status';
        status.setAttribute('aria-live', 'polite');
        nav.append(prev, status, next);

        const foot = card.querySelector(':scope > .table-foot');
        if (foot) card.insertBefore(nav, foot);
        else card.appendChild(nav);

        let handler = null;
        prev.addEventListener('click', () => {
            if (handler) handler(-1);
        });
        next.addEventListener('click', () => {
            if (handler) handler(1);
        });

        return {
            onChange(callback) {
                handler = callback;
            },
            render({ page, totalPages, start, end, total }) {
                nav.hidden = total === 0;
                prev.disabled = page <= 1;
                next.disabled = page >= totalPages;
                status.textContent = total === 0
                    ? ''
                    : `Halaman ${page} dari ${totalPages} · ${start + 1}–${end} dari ${total} ${unit}`;
            }
        };
    };

    document.querySelectorAll('[data-table-tools]').forEach((tools) => {
        const scope = tools.closest('main') || document;
        const search = tools.querySelector('[data-table-search]');
        const wrap = scope.querySelector('[data-table-wrap]');
        const table = wrap ? wrap.querySelector('table') : null;
        if (!search || !table) return;

        const rows = Array.from(table.querySelectorAll('tbody tr[data-table-row]'));
        if (rows.length === 0) return;
        table.dataset.paginationReady = '1';

        const buttons = Array.from(tools.querySelectorAll('[data-table-status]'));
        const count = tools.querySelector('[data-table-count]');
        const empty = scope.querySelector('[data-table-empty]');
        const unit = tools.dataset.tableUnit || 'data';
        const pageSize = Math.max(1, Number(table.dataset.pageSize) || 10);
        const pager = createPager(table, wrap, unit);
        const entries = rows.map((row) => ({
            row,
            text: normalize(row.dataset.filterText || row.textContent),
            statuses: (row.dataset.filterStatus || '').trim().split(/\s+/).filter(Boolean)
        }));
        let activeStatus = '';
        let page = 1;
        let matched = [];
        let totalPages = 1;

        const apply = (resetPage = false) => {
            if (resetPage) page = 1;
            const query = normalize(search.value);
            matched = entries.filter((entry) => (activeStatus === '' || entry.statuses.includes(activeStatus))
                && (query === '' || entry.text.includes(query)));
            totalPages = Math.max(1, Math.ceil(matched.length / pageSize));
            page = Math.min(page, totalPages);
            const start = (page - 1) * pageSize;
            const end = Math.min(start + pageSize, matched.length);
            const visibleRows = new Set(matched.slice(start, end).map((entry) => entry.row));

            entries.forEach((entry) => {
                entry.row.hidden = !visibleRows.has(entry.row);
            });

            if (wrap) wrap.hidden = matched.length === 0;
            if (empty) empty.hidden = matched.length !== 0;
            if (count) {
                count.textContent = matched.length === 0
                    ? `0 ${unit}`
                    : `Menampilkan ${start + 1}–${end} dari ${matched.length} ${unit}`;
            }
            pager.render({
                page,
                totalPages,
                start,
                end,
                total: matched.length
            });
        };

        pager.onChange((direction) => {
            page = Math.min(totalPages, Math.max(1, page + direction));
            apply();
        });

        const selectStatus = (value) => {
            activeStatus = value;
            buttons.forEach((button) => {
                const active = (button.dataset.tableStatus || '') === activeStatus;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            apply(true);
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => selectStatus(button.dataset.tableStatus || ''));
        });
        search.addEventListener('input', () => apply(true));
        scope.querySelectorAll('[data-table-reset]').forEach((button) => {
            button.addEventListener('click', () => {
                search.value = '';
                selectStatus('');
                search.focus();
            });
        });

        tools.hidden = false;
        apply(true);
    });

    document.querySelectorAll('.data-table').forEach((table) => {
        if (table.dataset.paginationReady === '1' || table.hasAttribute('data-server-pagination')) return;
        const wrap = table.closest('[data-table-wrap]') || table.closest('.table-wrap');
        if (!wrap) return;
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        if (rows.length === 0) return;

        const unit = table.dataset.tableUnit || 'data';
        const pageSize = Math.max(1, Number(table.dataset.pageSize) || 10);
        const pager = createPager(table, wrap, unit);
        let page = 1;

        const apply = () => {
            const totalPages = Math.max(1, Math.ceil(rows.length / pageSize));
            page = Math.min(page, totalPages);
            const start = (page - 1) * pageSize;
            const end = Math.min(start + pageSize, rows.length);
            rows.forEach((row, index) => {
                row.hidden = index < start || index >= end;
            });
            pager.render({
                page,
                totalPages,
                start,
                end,
                total: rows.length
            });
        };

        pager.onChange((direction) => {
            page = Math.min(Math.max(1, Math.ceil(rows.length / pageSize)), Math.max(1, page + direction));
            apply();
        });
        apply();
    });
})();
