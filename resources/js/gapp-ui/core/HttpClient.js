/**
 * Client HTTP générique pour la librairie gapp-ui.
 * Gère les en-têtes Laravel (CSRF, JSON), l'extraction des erreurs 422 et des BlException.
 */
export class HttpClient {
    /**
     * Récupère le jeton CSRF depuis la balise meta du document.
     * @returns {string}
     */
    static getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    /**
     * Exécute une requête fetch JSON et normalise les réponses et erreurs Laravel.
     * @param {string} url
     * @param {RequestInit} options
     * @returns {Promise<any>}
     */
    static async request(url, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.body && !(options.body instanceof FormData)
                ? { 'Content-Type': 'application/json' }
                : {}),
            ...(method !== 'GET' && method !== 'HEAD'
                ? { 'X-CSRF-TOKEN': HttpClient.getCsrfToken() }
                : {}),
            ...(options.headers || {}),
        };

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            method,
            headers,
        });

        const contentType = response.headers.get('content-type') || '';
        const payload = contentType.includes('application/json')
            ? await response.json().catch(() => ({}))
            : { message: await response.text().catch(() => '') };

        if (!response.ok) {
            const error = new Error(
                payload.message || `Erreur HTTP ${response.status}`
            );
            error.status = response.status;
            error.errors = payload.errors || {};
            error.isValidation = response.status === 422 && Object.keys(error.errors).length > 0;
            error.isBusinessRule = response.status === 422 && !error.isValidation;
            error.payload = payload;
            throw error;
        }

        return payload;
    }

    static get(url, params = {}) {
        const cleanParams = Object.fromEntries(
            Object.entries(params).filter(([, value]) => value !== null && value !== undefined && value !== '')
        );
        const queryString = new URLSearchParams(cleanParams).toString();
        const fullUrl = queryString
            ? `${url}${url.includes('?') ? '&' : '?'}${queryString}`
            : url;

        return HttpClient.request(fullUrl, { method: 'GET' });
    }

    static post(url, data = {}) {
        return HttpClient.request(url, {
            method: 'POST',
            body: data instanceof FormData ? data : JSON.stringify(data),
        });
    }

    static put(url, data = {}) {
        return HttpClient.request(url, {
            method: 'PUT',
            body: data instanceof FormData ? data : JSON.stringify(data),
        });
    }

    static patch(url, data = {}, headers = {}) {
        return HttpClient.request(url, {
            method: 'PATCH',
            headers,
            body: data instanceof FormData ? data : JSON.stringify(data),
        });
    }

    static delete(url, data = null) {
        return HttpClient.request(url, {
            method: 'DELETE',
            ...(data ? { body: JSON.stringify(data) } : {}),
        });
    }
}
