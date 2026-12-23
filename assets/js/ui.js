(() => {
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

    document.querySelectorAll('[data-table-tools]').forEach((tools) => {
        const scope = tools.closest('main') || document;
        const search = tools.querySelector('[data-table-search]');
        const wrap = scope.querySelector('[data-table-wrap]');
        const table = wrap ? wrap.querySelector('table') : null;
        if (!search || !table) return;

        const rows = Array.from(table.querySelectorAll('tbody tr[data-table-row]'));
        if (rows.length === 0) return;

        const buttons = Array.from(tools.querySelectorAll('[data-table-status]'));
        const count = tools.querySelector('[data-table-count]');
        const empty = scope.querySelector('[data-table-empty]');
        const total = rows.length;
        const unit = tools.dataset.tableUnit || 'data';
        const entries = rows.map((row) => ({
            row,
            text: normalize(row.dataset.filterText || row.textContent),
            status: row.dataset.filterStatus || ''
        }));
        let activeStatus = '';

        const apply = () => {
            const query = normalize(search.value);
            let visible = 0;

            entries.forEach((entry) => {
                const show = (activeStatus === '' || entry.status === activeStatus)
                    && (query === '' || entry.text.includes(query));
                entry.row.hidden = !show;
                if (show) visible++;
            });

            if (wrap) wrap.hidden = visible === 0;
            if (empty) empty.hidden = visible !== 0;
            if (count) {
                const filtered = query !== '' || activeStatus !== '';
                count.textContent = filtered
                    ? `Menampilkan ${visible} dari ${total} ${unit}`
                    : `${total} ${unit}`;
            }
        };

        const selectStatus = (value) => {
            activeStatus = value;
            buttons.forEach((button) => {
                const active = (button.dataset.tableStatus || '') === activeStatus;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            apply();
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => selectStatus(button.dataset.tableStatus || ''));
        });
        search.addEventListener('input', apply);
        scope.querySelectorAll('[data-table-reset]').forEach((button) => {
            button.addEventListener('click', () => {
                search.value = '';
                selectStatus('');
                search.focus();
            });
        });

        tools.hidden = false;
        apply();
    });
})();
