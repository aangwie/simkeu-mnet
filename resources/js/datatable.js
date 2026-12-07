/**
 * DataTable ringan tanpa dependensi.
 *
 * Fitur:
 * - Pencarian instan pada baris yang sudah tampil (tanpa reload).
 * - Autocomplete saran dari data yang ada saat mengetik.
 * - Live search ke server (debounce) sehingga hasil lintas halaman ikut tampil.
 * - Penanda jumlah baris dan status pemuatan.
 * - Pemotongan data sisi klien dengan pemilih ukuran halaman (10/20/50/100).
 *
 * Markup yang dibutuhkan:
 *   <input data-datatable-search>          (opsional: di dalam [data-datatable-search-wrap])
 *   <div data-datatable-suggestions></div> (opsional, di dalam wrap yang sama)
 *   <table data-datatable data-datatable-page-size="20">
 *     <tbody data-datatable-body> ... </tbody>
 *   </table>
 *   <select data-datatable-page-size> ... </select> (opsional, di kartu yang sama)
 *   <div data-datatable-pagination> ... </div>
 *   <span data-datatable-count></span>
 *   <span data-datatable-loading></span>
 */

const DEBOUNCE_MS = 280;
const MAX_SUGGESTIONS = 8;

class DataTable {
    constructor(table) {
        this.table = table;
        this.body = table.querySelector('[data-datatable-body]') || table.querySelector('tbody');
        this.searchInput = this.resolveSearchInput();
        this.suggestionsBox = this.searchInput
            ?.closest('[data-datatable-search-wrap]')
            ?.querySelector('[data-datatable-suggestions]');
        this.clearButton = this.searchInput
            ?.closest('[data-datatable-search-wrap]')
            ?.querySelector('[data-datatable-clear]');
        this.pagination = document.querySelector('[data-datatable-pagination]');
        this.countLabel = document.querySelector('[data-datatable-count]');
        this.loadingLabel = document.querySelector('[data-datatable-loading]');

        this.liveUrl = table.dataset.datatableUrl || window.location.pathname;
        // Pemilih ukuran halaman boleh berada di toolbar kartu yang sama.
        this.pageSizeSelect = table.closest('.card')?.querySelector('[data-datatable-page-size]') ?? null;
        this.pageSize = Number.parseInt(
            table.dataset.datatablePageSize || this.pageSizeSelect?.value || '',
            10,
        );
        this.clientPagination = Number.isFinite(this.pageSize) && this.pageSize > 0;
        this.live = table.dataset.datatableLive !== 'false' && !this.clientPagination;
        this.currentPage = 1;
        this.timer = null;
        this.controller = null;
        this.activeSuggestion = -1;
        this.lastRequested = null;
        this.rows = [];
        this.matchedRows = [];

        if (!this.body) {
            return;
        }

        this.collectRows();
        this.bindSearch();
        this.bindSuggestions();
        this.bindClientPagination();
        this.bindPageSize();

        if (this.clientPagination) {
            this.applyFilter(this.searchInput?.value.trim() ?? '');
        } else {
            this.updateCount();
        }
    }

    resolveSearchInput() {
        const selector = this.table.dataset.search;

        if (selector) {
            return document.querySelector(selector);
        }

        return document.querySelector('[data-datatable-search]');
    }

    collectRows() {
        this.rows = Array.from(this.body.querySelectorAll('tr')).filter(
            (row) => !row.querySelector('td[colspan]') && !row.hasAttribute('data-datatable-empty'),
        );

        this.rows.forEach((row) => {
            if (!row.dataset.search) {
                row.dataset.search = row.textContent.replace(/\s+/g, ' ').trim().toLowerCase();
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Pencarian instan                                                    */
    /* ------------------------------------------------------------------ */
    bindSearch() {
        if (!this.searchInput) {
            return;
        }

        this.searchInput.addEventListener('input', () => {
            const query = this.searchInput.value.trim();

            this.applyFilter(query);
            this.renderSuggestions(query);
            this.toggleClearButton(query);
            this.scheduleFetch(query);
        });

        this.searchInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                this.commitSuggestion();
                return;
            }

            if (event.key === 'Escape') {
                this.closeSuggestions();
                return;
            }

            if (!this.suggestionsBox || this.suggestionsBox.classList.contains('hidden')) {
                return;
            }

            const items = Array.from(this.suggestionsBox.querySelectorAll('[data-suggestion-item]'));

            if (!items.length) {
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                const step = event.key === 'ArrowDown' ? 1 : -1;
                this.activeSuggestion = (this.activeSuggestion + step + items.length) % items.length;
                items.forEach((item, index) => {
                    item.classList.toggle('bg-brand-50', index === this.activeSuggestion);
                    item.classList.toggle('text-brand-800', index === this.activeSuggestion);
                });
            }
        });

        this.searchInput.addEventListener('focus', () => {
            if (this.searchInput.value.trim() !== '') {
                this.renderSuggestions(this.searchInput.value.trim());
            }
        });

        this.clearButton?.addEventListener('click', () => {
            this.searchInput.value = '';
            this.applyFilter('');
            this.closeSuggestions();
            this.toggleClearButton('');
            this.fetchServer('');
            this.searchInput.focus();
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-datatable-search-wrap]')) {
                this.closeSuggestions();
            }
        });

        // Pintasan "/" untuk fokus ke kolom pencarian.
        document.addEventListener('keydown', (event) => {
            const tag = document.activeElement?.tagName;
            const typing = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';

            if (event.key === '/' && !typing) {
                event.preventDefault();
                this.searchInput.focus();
            }
        });

        if (this.searchInput.value.trim() !== '') {
            this.applyFilter(this.searchInput.value.trim());
            this.toggleClearButton(this.searchInput.value.trim());
        }
    }

    applyFilter(query) {
        const keyword = query.toLowerCase();

        this.matchedRows = this.rows.filter(
            (row) => keyword === '' || (row.dataset.search || '').includes(keyword),
        );

        if (this.clientPagination) {
            this.currentPage = 1;
            this.renderPage();
            return;
        }

        let visible = 0;

        this.rows.forEach((row) => {
            const match = keyword === '' || (row.dataset.search || '').includes(keyword);
            row.classList.toggle('hidden', !match);
            if (match) {
                visible++;
            }
        });

        this.toggleEmptyState(visible === 0 && this.rows.length > 0);
        this.updateCount(visible);
    }

    /* ------------------------------------------------------------------ */
    /* Pemotongan data (client-side pagination)                            */
    /* ------------------------------------------------------------------ */
    bindClientPagination() {
        if (!this.clientPagination || !this.pagination) {
            return;
        }

        this.pagination.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-datatable-page]');

            if (!trigger || trigger.disabled) {
                return;
            }

            const page = Number.parseInt(trigger.dataset.datatablePage, 10);

            if (!Number.isFinite(page)) {
                return;
            }

            this.currentPage = page;
            this.renderPage();
        });
    }

    /**
     * Pemilih jumlah baris per halaman (10/20/50/100). Hanya berlaku untuk
     * tabel dengan pemotongan data sisi klien.
     */
    bindPageSize() {
        if (!this.pageSizeSelect) {
            return;
        }

        this.pageSizeSelect.value = String(this.pageSize);

        this.pageSizeSelect.addEventListener('change', () => {
            const size = Number.parseInt(this.pageSizeSelect.value, 10);

            if (!Number.isFinite(size) || size <= 0) {
                return;
            }

            this.pageSize = size;
            this.currentPage = 1;

            if (this.clientPagination) {
                this.renderPage();
            }
        });
    }

    renderPage() {
        const total = this.matchedRows.length;
        const lastPage = Math.max(1, Math.ceil(total / this.pageSize));

        this.currentPage = Math.min(Math.max(1, this.currentPage), lastPage);

        const startIndex = (this.currentPage - 1) * this.pageSize;
        const endIndex = Math.min(startIndex + this.pageSize, total);

        this.rows.forEach((row) => row.classList.add('hidden'));
        this.matchedRows.slice(startIndex, endIndex).forEach((row) => row.classList.remove('hidden'));

        this.toggleEmptyState(total === 0 && this.rows.length > 0);

        if (this.countLabel) {
            this.countLabel.textContent = total === 0
                ? 'Tidak ada data'
                : `Menampilkan ${startIndex + 1}\u2013${endIndex} dari ${total} baris`;
        }

        this.renderClientPagination(total, lastPage);
    }

    renderClientPagination(total, lastPage) {
        if (!this.pagination) {
            return;
        }

        if (lastPage <= 1) {
            this.pagination.innerHTML = '';

            return;
        }

        const start = (this.currentPage - 1) * this.pageSize + 1;
        const end = Math.min(this.currentPage * this.pageSize, total);
        const firstNumber = Math.max(1, Math.min(this.currentPage - 2, lastPage - 4));
        const lastNumber = Math.min(lastPage, firstNumber + 4);

        const previousIcon = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>';
        const nextIcon = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>';

        let numbers = '';
        for (let page = firstNumber; page <= lastNumber; page += 1) {
            numbers += page === this.currentPage
                ? `<span aria-current="page" class="grid h-9 min-w-9 place-items-center rounded-lg bg-brand-600 px-2 text-xs font-extrabold text-white shadow-sm shadow-brand-600/25">${page}</span>`
                : `<button type="button" data-datatable-page="${page}"
                    class="grid h-9 min-w-9 place-items-center rounded-lg border border-slate-200 px-2 text-xs font-bold text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">${page}</button>`;
        }

        const previous = this.currentPage > 1
            ? `<button type="button" data-datatable-page="${this.currentPage - 1}"
                class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700" aria-label="Halaman sebelumnya">${previousIcon}</button>`
            : `<span class="grid h-9 w-9 cursor-not-allowed place-items-center rounded-lg border border-slate-200 text-slate-300" aria-disabled="true">${previousIcon}</span>`;

        const next = this.currentPage < lastPage
            ? `<button type="button" data-datatable-page="${this.currentPage + 1}"
                class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700" aria-label="Halaman berikutnya">${nextIcon}</button>`
            : `<span class="grid h-9 w-9 cursor-not-allowed place-items-center rounded-lg border border-slate-200 text-slate-300" aria-disabled="true">${nextIcon}</span>`;

        this.pagination.innerHTML = `
            <nav role="navigation" aria-label="Navigasi halaman"
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row">
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-bold text-slate-700">${start}</span>
                    &ndash; <span class="font-bold text-slate-700">${end}</span>
                    dari <span class="font-bold text-slate-700">${total}</span> data
                </p>
                <div class="flex items-center gap-1">
                    ${previous}
                    <div class="hidden items-center gap-1 sm:flex">${numbers}</div>
                    <span class="text-xs font-bold text-slate-500 sm:hidden">${this.currentPage} / ${lastPage}</span>
                    ${next}
                </div>
            </nav>`;
    }

    toggleEmptyState(show) {
        const existing = this.body.querySelector('[data-datatable-empty]');

        if (!show) {
            existing?.remove();

            return;
        }

        if (existing) {
            return;
        }

        const columns = this.table.querySelectorAll('thead th').length || 1;
        const row = document.createElement('tr');
        row.setAttribute('data-datatable-empty', '');
        row.innerHTML = `<td colspan="${columns}" class="px-4 py-10 text-center text-sm text-slate-500">
            Tidak ada data yang cocok dengan pencarian "<span class="font-semibold text-slate-700"></span>".
        </td>`;
        row.querySelector('span').textContent = this.searchInput?.value ?? '';
        this.body.appendChild(row);
    }

    updateCount(visible = null) {
        if (!this.countLabel) {
            return;
        }

        const total = this.rows.length;
        const shown = visible === null ? total : visible;

        this.countLabel.textContent = total === 0 ? 'Tidak ada data' : `Menampilkan ${shown} dari ${total} baris`;
    }

    toggleClearButton(query) {
        this.clearButton?.classList.toggle('hidden', query === '');
    }

    /* ------------------------------------------------------------------ */
    /* Autocomplete                                                        */
    /* ------------------------------------------------------------------ */
    bindSuggestions() {
        this.suggestionsBox?.addEventListener('click', (event) => {
            const item = event.target.closest('[data-suggestion-item]');

            if (!item) {
                return;
            }

            this.pickSuggestion(item.dataset.value || '');
        });
    }

    suggestionPool() {
        const pool = new Map();

        this.rows.forEach((row) => {
            // Prioritaskan label khusus, lalu tautan/paragraf (nama, kode) agar
            // tidak menangkap inisial avatar atau kolom checkbox.
            const node = row.querySelector('[data-datatable-label]')
                || row.querySelector('td a, td p')
                || row.querySelector('td');
            const label = (node?.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 70);

            if (label.length > 1) {
                pool.set(label.toLowerCase(), label);
            }
        });

        return Array.from(pool.values());
    }

    renderSuggestions(query) {
        if (!this.suggestionsBox) {
            return;
        }

        const keyword = query.toLowerCase();

        if (keyword === '') {
            this.closeSuggestions();
            return;
        }

        const matches = this.suggestionPool()
            .filter((label) => label.toLowerCase().includes(keyword))
            .slice(0, MAX_SUGGESTIONS);

        if (!matches.length) {
            this.closeSuggestions();
            return;
        }

        this.suggestionsBox.innerHTML = matches
            .map((label) => {
                const index = label.toLowerCase().indexOf(keyword);
                const before = label.slice(0, index);
                const hit = label.slice(index, index + keyword.length);
                const after = label.slice(index + keyword.length);

                return `<button type="button" data-suggestion-item data-value="${this.escape(label)}"
                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-brand-50 hover:text-brand-800">
                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <span class="truncate">${this.escape(before)}<mark class="rounded bg-accent-100 px-0.5 font-bold text-accent-800">${this.escape(hit)}</mark>${this.escape(after)}</span>
                </button>`;
            })
            .join('');

        this.activeSuggestion = -1;
        this.suggestionsBox.classList.remove('hidden');
    }

    closeSuggestions() {
        this.suggestionsBox?.classList.add('hidden');
        this.activeSuggestion = -1;
    }

    commitSuggestion() {
        const items = Array.from(this.suggestionsBox?.querySelectorAll('[data-suggestion-item]') ?? []);

        if (this.activeSuggestion >= 0 && items[this.activeSuggestion]) {
            this.pickSuggestion(items[this.activeSuggestion].dataset.value || '');
        } else {
            this.closeSuggestions();
            this.fetchServer(this.searchInput?.value.trim() ?? '');
        }
    }

    pickSuggestion(value) {
        if (!this.searchInput) {
            return;
        }

        this.searchInput.value = value;
        this.applyFilter(value);
        this.toggleClearButton(value);
        this.closeSuggestions();
        this.fetchServer(value);
    }

    escape(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /* ------------------------------------------------------------------ */
    /* Live search ke server                                               */
    /* ------------------------------------------------------------------ */
    scheduleFetch(query) {
        if (!this.live) {
            return;
        }

        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.fetchServer(query), DEBOUNCE_MS);
    }

    async fetchServer(query) {
        if (!this.live) {
            return;
        }

        const url = new URL(this.liveUrl, window.location.origin);
        const params = new URLSearchParams(window.location.search);

        params.delete('page');

        if (query) {
            params.set('q', query);
        } else {
            params.delete('q');
        }

        url.search = params.toString();

        if (this.lastRequested === url.toString()) {
            return;
        }

        this.lastRequested = url.toString();
        this.controller?.abort();
        this.controller = new AbortController();
        this.setLoading(true);

        try {
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: this.controller.signal,
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const html = await response.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const newBody = parsed.querySelector('[data-datatable-body]');
            const newPagination = parsed.querySelector('[data-datatable-pagination]');

            if (!newBody) {
                return;
            }

            this.body.innerHTML = newBody.innerHTML;
            this.collectRows();
            this.applyFilter(query);

            if (this.pagination && newPagination) {
                this.pagination.innerHTML = newPagination.innerHTML;
            }

            window.history.replaceState({}, '', url.toString());
        } catch (error) {
            if (error.name !== 'AbortError') {
                // Biarkan hasil filter sisi klien tetap tampil bila server gagal.
                this.applyFilter(query);
            }
        } finally {
            this.setLoading(false);
        }
    }

    setLoading(state) {
        this.loadingLabel?.classList.toggle('hidden', !state);
        this.loadingLabel?.classList.toggle('inline-flex', state);
    }
}

export function initDataTables() {
    document.querySelectorAll('table[data-datatable]').forEach((table) => {
        if (table.dataset.datatableReady === 'true') {
            return;
        }

        table.dataset.datatableReady = 'true';
        new DataTable(table);
    });
}
