/**
 * Repire — Progressive Vanilla ES6 Client Helpers
 * Provides automatic CI4 CSRF header injection (`X-CSRF-TOKEN`) and Bootstrap Toast initialization.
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
        if (token !== '') {
            headers[csrfHeaderName()] = token;
        }
        return headers;
    };

    const safeFetch = (url, options = {}) => {
        const method = (options.method || 'GET').toUpperCase();
        const mutating = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
        const headers = mutating
            ? csrfHeaders({ 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) })
            : { 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) };

        return window.fetch(url, {
            credentials: 'same-origin',
            ...options,
            method,
            headers,
        });
    };

    window.Repire = Object.freeze({
        csrfHeaderName,
        csrfTokenValue,
        csrfHeaders,
        fetch: safeFetch,
    });

    document.addEventListener('DOMContentLoaded', () => {
        if (window.bootstrap && window.bootstrap.Toast) {
            document.querySelectorAll('.toast[data-repire-autohide="true"]').forEach((toastEl) => {
                const toast = new window.bootstrap.Toast(toastEl);
                toast.show();
            });
        }
    });
})();
