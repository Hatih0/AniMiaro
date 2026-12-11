(() => {
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm || 'Confirmer cette action ?')) {
            event.preventDefault();
        }
    });

    const normalize = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLocaleLowerCase('fr');

    const getRows = (table) => Array.from(table.tBodies).flatMap((body) => Array.from(body.rows));

    document.querySelectorAll('table.data-table').forEach((table, tableIndex) => {
        const host = table.closest('.table-container') || table.parentElement;
        const headers = Array.from(table.tHead?.rows[0]?.cells ?? []);
        const rows = getRows(table);
        if (!host || headers.length === 0 || rows.length === 0) return;

        const toolbar = document.createElement('section');
        toolbar.className = 'table-tools';
        toolbar.setAttribute('aria-label', 'Recherche, filtres et tri du tableau');

        const searchLabel = document.createElement('label');
        searchLabel.className = 'table-tools-search';
        searchLabel.textContent = 'Rechercher';
        const search = document.createElement('input');
        search.type = 'search';
        search.placeholder = 'Saisir un mot-clé…';
        search.autocomplete = 'off';
        searchLabel.append(search);
        toolbar.append(searchLabel);

        const filtersPanel = document.createElement('details');
        filtersPanel.className = 'table-tools-filters';
        const filtersSummary = document.createElement('summary');
        filtersSummary.textContent = 'Filtres par colonne';
        filtersPanel.append(filtersSummary);

        const filtersGrid = document.createElement('div');
        filtersGrid.className = 'table-tools-grid';
        const filters = headers.map((header, columnIndex) => {
            const labelText = header.textContent.trim().replace(/[↕↑↓]/g, '') || `Colonne ${columnIndex + 1}`;
            const label = document.createElement('label');
            label.textContent = labelText;

            const values = [...new Set(rows.map((row) => row.cells[columnIndex]?.textContent.trim() ?? ''))]
                .filter(Boolean)
                .sort((left, right) => left.localeCompare(right, 'fr', { numeric: true, sensitivity: 'base' }));
            const control = values.length <= 30 ? document.createElement('select') : document.createElement('input');
            if (control instanceof HTMLSelectElement) {
                const allOption = document.createElement('option');
                allOption.value = '';
                allOption.textContent = 'Toutes les valeurs';
                control.append(allOption);
                values.forEach((value) => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = value;
                    control.append(option);
                });
            } else {
                control.type = 'search';
                control.placeholder = `Filtrer ${labelText.toLocaleLowerCase('fr')}`;
            }
            control.dataset.column = String(columnIndex);
            label.append(control);
            filtersGrid.append(label);
            return control;
        });
        filtersPanel.append(filtersGrid);

        const reset = document.createElement('button');
        reset.type = 'button';
        reset.className = 'btn btn-secondary btn-small';
        reset.textContent = 'Effacer les filtres';
        filtersPanel.append(reset);
        toolbar.append(filtersPanel);

        const resultCount = document.createElement('span');
        resultCount.className = 'table-tools-count';
        resultCount.setAttribute('aria-live', 'polite');
        toolbar.append(resultCount);
        host.before(toolbar);

        const applyFilters = () => {
            const query = normalize(search.value);
            let visibleCount = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || normalize(row.textContent).includes(query);
                const matchesColumns = filters.every((control) => {
                    const columnIndex = Number(control.dataset.column);
                    const cellText = normalize(row.cells[columnIndex]?.textContent ?? '');
                    const filterValue = normalize(control.value);
                    return !filterValue || cellText.includes(filterValue);
                });
                row.hidden = !(matchesSearch && matchesColumns);
                if (!row.hidden) visibleCount += 1;
            });
            resultCount.textContent = `${visibleCount} / ${rows.length} ligne(s)`;
        };

        search.addEventListener('input', applyFilters);
        filters.forEach((control) => control.addEventListener('input', applyFilters));
        reset.addEventListener('click', () => {
            search.value = '';
            filters.forEach((control) => { control.value = ''; });
            applyFilters();
        });

        headers.forEach((header, columnIndex) => {
            header.tabIndex = 0;
            header.setAttribute('role', 'button');
            header.setAttribute('aria-label', `Trier par ${header.textContent.trim()}`);
            header.classList.add('table-sortable');
            header.setAttribute('aria-sort', 'none');

            const indicator = document.createElement('span');
            indicator.className = 'table-sort-indicator';
            indicator.setAttribute('aria-hidden', 'true');
            indicator.textContent = '↕';
            header.append(' ', indicator);

            const sort = () => {
                const ascending = header.dataset.sortDirection !== 'ascending';
                headers.forEach((other) => {
                    other.dataset.sortDirection = '';
                    other.setAttribute('aria-sort', 'none');
                    const icon = other.querySelector('.table-sort-indicator');
                    if (icon) icon.textContent = '↕';
                });
                header.dataset.sortDirection = ascending ? 'ascending' : 'descending';
                header.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
                indicator.textContent = ascending ? '↑' : '↓';

                const sorted = [...rows].sort((left, right) => {
                    const a = left.cells[columnIndex]?.textContent.trim() ?? '';
                    const b = right.cells[columnIndex]?.textContent.trim() ?? '';
                    return a.localeCompare(b, 'fr', { numeric: true, sensitivity: 'base' }) * (ascending ? 1 : -1);
                });
                sorted.forEach((row) => table.tBodies[0].append(row));
            };

            header.addEventListener('click', sort);
            header.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    sort();
                }
            });
        });

        applyFilters();
    });
})();
