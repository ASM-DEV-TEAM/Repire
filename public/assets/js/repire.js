/**
 * Repire — Progressive Vanilla ES6 Client Helpers
 * - CI4 CSRF header injection (`X-CSRF-TOKEN`)
 * - Bootstrap toast init
 * - Tabulator DataTable init for tables marked with `data-repire-table="true"`
 * - Lightweight AJAX CRUD modal helper for list pages (no full page refresh)
 */
(() => {
    'use strict';

    const getMetaContent = (name) => {
        const el = document.querySelector(`meta[name="${name}"]`);
        return el ? el.getAttribute('content') || '' : '';
    };

    const csrfHeaderName = () => getMetaContent('csrf-header') || 'X-CSRF-TOKEN';
    const csrfTokenValue = () => getMetaContent('csrf-token');

    const csrfHeaders = (extraHeaders = {}) => {
        const headers = { ...extraHeaders };
        const token = csrfTokenValue();
        if (token !== '') headers[csrfHeaderName()] = token;
        return headers;
    };

    const safeFetch = (url, options = {}) => {
        const method = (options.method || 'GET').toUpperCase();
        const mutating = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
        const headers = mutating
            ? csrfHeaders({ 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) })
            : { 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) };
        return window.fetch(url, { credentials: 'same-origin', ...options, method, headers });
    };

    const notify = (message, type = 'success') => {
        const container = document.getElementById('repire-toast-container');
        if (!container || !window.bootstrap) {
            // fallback: simple alert area
            console.log(`[${type}] ${message}`);
            return;
        }
        const map = { success: 'text-bg-success', error: 'text-bg-danger', warning: 'text-bg-warning', info: 'text-bg-primary' };
        const el = document.createElement('div');
        el.className = `toast align-items-center border-0 ${map[type] || map.info}`;
        el.setAttribute('role', 'alert');
        el.setAttribute('aria-live', 'assertive');
        el.setAttribute('aria-atomic', 'true');
        el.innerHTML = `<div class="d-flex"><div class="toast-body">${escapeHtml(message)}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
        container.appendChild(el);
        const t = new window.bootstrap.Toast(el, { delay: 2600 });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        t.show();
    };

    const escapeHtml = (s) => String(s)
        .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;').replaceAll("'", '&#039;');

    const initTabulatorTables = () => {
        if (typeof window.Tabulator === 'undefined') return;
        document.querySelectorAll('table[data-repire-table="true"]').forEach((tableEl) => {
            if (tableEl.dataset.tabulatorInit === '1') return;

            const actionCol = tableEl.dataset.repireActionColumn;
            const columns = [];
            tableEl.querySelectorAll('thead th').forEach((th, index) => {
                const label = (th.textContent || '').trim();
                const isAction = actionCol ? String(index) === String(actionCol) : /action|actions/i.test(label);
                columns.push({
                    title: label || `Column ${index + 1}`,
                    field: `col_${index}`,
                    headerSort: !isAction,
                    formatter: 'html',
                    hozAlign: isAction ? 'right' : 'left',
                    headerHozAlign: isAction ? 'right' : 'left',
                    minWidth: isAction ? 120 : 90,
                    widthGrow: isAction ? 1 : 2,
                    resizable: true,
                });
            });

            const rows = [];
            tableEl.querySelectorAll('tbody tr').forEach((tr) => {
                const cells = tr.querySelectorAll('td');
                if (cells.length === 0) return;
                if (cells.length === 1 && tr.querySelector('td[colspan]')) return;
                const row = { __id: tr.dataset.id || '' };
                cells.forEach((td, index) => { row[`col_${index}`] = td.innerHTML.trim(); });
                rows.push(row);
            });

            const options = {
                data: rows,
                columns,
                layout: 'fitDataStretch',
                responsiveLayout: false,
                pagination: tableEl.dataset.repirePagination !== 'false',
                paginationSize: Number(tableEl.dataset.repirePageSize || 10),
                paginationSizeSelector: [10, 25, 50, 100],
                movableColumns: false,
                placeholder: tableEl.dataset.repirePlaceholder || 'No records found',
                columnDefaults: { headerSortTristate: true },
                height: 'auto',
            };

            const holder = document.createElement('div');
            holder.className = 'repire-tabulator';
            tableEl.parentNode.insertBefore(holder, tableEl);
            tableEl.style.display = 'none';
            tableEl.dataset.tabulatorInit = '1';
            holder.dataset.repireTableFor = tableEl.id || '';

            try {
                const table = new window.Tabulator(holder, options);
                holder._repireTabulator = table;
                tableEl._repireTabulator = table;
            } catch (e) {
                tableEl.style.display = '';
                holder.remove();
                console.warn('Repire: Tabulator init failed', e);
            }
        });
    };

    const setFormErrors = (form, errors) => {
        form.querySelectorAll('[data-error-for]').forEach((el) => { el.textContent = ''; el.classList.add('d-none'); });
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        Object.entries(errors || {}).forEach(([name, msg]) => {
            const input = form.querySelector(`[name="${CSS.escape(name)}"]`);
            if (input) input.classList.add('is-invalid');
            const err = form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);
            if (err) { err.textContent = String(msg); err.classList.remove('d-none'); }
        });
    };

    const clearForm = (form) => {
        form.reset();
        setFormErrors(form, {});
        const idInput = form.querySelector('[name="id"]');
        if (idInput) idInput.value = '';
    };

    const fillForm = (form, data) => {
        clearForm(form);
        Object.entries(data || {}).forEach(([key, value]) => {
            const field = form.querySelector(`[name="${CSS.escape(key)}"]`);
            if (!field) return;
            if (field.type === 'checkbox') field.checked = !!value;
            else field.value = value == null ? '' : String(value);
        });
    };

    const refreshCrudTable = async (tableEl) => {
        const source = tableEl.dataset.repireSource;
        if (!source) { window.location.reload(); return; }
        const res = await safeFetch(source, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (!res.ok || !json.ok) throw new Error(json.message || 'Failed to load data');
        const rows = json.data || [];
        const render = tableEl.dataset.repireRender;
        const renderFn = render && window.RepireRenderers ? window.RepireRenderers[render] : null;
        if (renderFn) {
            const built = renderFn(rows);
            const tab = tableEl._repireTabulator;
            if (tab) { tab.setColumns(built.columns); tab.setData(built.rows); return; }
        }
        // fallback: reload
        window.location.reload();
    };

    const initCrud = () => {
        document.querySelectorAll('[data-repire-crud="true"]').forEach((root) => {
            const modalEl = root.querySelector('[data-crud-modal]');
            const form = root.querySelector('[data-crud-form]');
            const tableEl = root.querySelector('table[data-repire-table="true"]');
            if (!modalEl || !form || !window.bootstrap) return;
            const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            const titleEl = modalEl.querySelector('[data-crud-title]');
            const submitBtn = form.querySelector('[data-crud-submit]');
            const createUrl = root.dataset.createUrl || form.action;
            const updateUrlTpl = root.dataset.updateUrl || form.action; // contains __ID__
            const showUrlTpl = root.dataset.showUrl || '';

            root.querySelectorAll('[data-crud-create]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    clearForm(form);
                    form.action = createUrl;
                    if (titleEl) titleEl.textContent = root.dataset.createTitle || 'Create';
                    modal.show();
                });
            });

            root.addEventListener('click', async (e) => {
                const editBtn = e.target.closest('[data-crud-edit]');
                if (editBtn) {
                    e.preventDefault();
                    const id = editBtn.dataset.crudEdit;
                    if (!id) return;
                    try {
                        const url = showUrlTpl.replace('__ID__', encodeURIComponent(id));
                        const res = await safeFetch(url, { headers: { 'Accept': 'application/json' } });
                        const json = await res.json();
                        if (!res.ok || !json.ok) throw new Error(json.message || 'Failed to load record');
                        fillForm(form, json.data || {});
                        const idInput = form.querySelector('[name="id"]');
                        if (idInput) idInput.value = String(json.data.id || id);
                        form.action = updateUrlTpl.replace('__ID__', encodeURIComponent(id));
                        if (titleEl) titleEl.textContent = root.dataset.editTitle || 'Edit';
                        modal.show();
                    } catch (err) {
                        notify(err.message || 'Failed to load record', 'error');
                    }
                    return;
                }

                const delBtn = e.target.closest('[data-crud-delete]');
                if (delBtn) {
                    e.preventDefault();
                    const id = delBtn.dataset.crudDelete;
                    const url = (delBtn.dataset.crudDeleteUrl || '').replace('__ID__', encodeURIComponent(id));
                    if (!id || !url) return;
                    if (!window.confirm(delBtn.dataset.confirm || 'Delete this record?')) return;
                    try {
                        const res = await safeFetch(url, { method: 'POST', headers: { 'Accept': 'application/json' } });
                        const json = await res.json();
                        if (!res.ok || !json.ok) throw new Error(json.message || 'Delete failed');
                        notify(json.message || 'Deleted', 'success');
                        if (tableEl) await refreshCrudTable(tableEl);
                    } catch (err) {
                        notify(err.message || 'Delete failed', 'error');
                    }
                }
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                setFormErrors(form, {});
                if (submitBtn) submitBtn.disabled = true;
                try {
                    const fd = new FormData(form);
                    const res = await safeFetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
                    const json = await res.json().catch(() => ({}));
                    if (res.status === 422) { setFormErrors(form, json.errors || {}); throw new Error(json.message || 'Validation failed'); }
                    if (!res.ok || !json.ok) throw new Error(json.message || 'Save failed');
                    modal.hide();
                    notify(json.message || 'Saved', 'success');
                    if (tableEl) await refreshCrudTable(tableEl);
                } catch (err) {
                    notify(err.message || 'Save failed', 'error');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        });
    };

    window.Repire = Object.freeze({
        csrfHeaderName,
        csrfTokenValue,
        csrfHeaders,
        fetch: safeFetch,
        notify,
        initTabulatorTables,
        initCrud,
    });

    document.addEventListener('DOMContentLoaded', () => {
        if (window.bootstrap && window.bootstrap.Toast) {
            document.querySelectorAll('.toast[data-repire-autohide="true"]').forEach((toastEl) => {
                new window.bootstrap.Toast(toastEl).show();
            });
        }
        initTabulatorTables();
        initCrud();
    });
})();
