/**
 * Utilitaire stateless de synchronisation entre l'état du tableau (search, sort, dir, page, per_page et filtres opt-in)
 * et les paramètres d'URL du navigateur (remplace ViewState côté client).
 */
export class UrlQuerySync {
    /**
     * Lit les paramètres initiaux depuis l'URL courante.
     * @param {object} defaults
     * @param {string[]} filterKeys
     * @returns {object}
     */
    static read(defaults = {}, filterKeys = []) {
        const params = new URLSearchParams(window.location.search);
        const filters = {};

        if (Array.isArray(filterKeys)) {
            filterKeys.forEach((key) => {
                if (!key) return;
                const raw = params.has(key) ? params.get(key) : params.get(`filters[${key}]`);
                if (raw !== null && raw !== '') {
                    filters[key] = raw;
                }
            });
        }

        for (const [paramKey, paramValue] of params.entries()) {
            const match = paramKey.match(/^filters\[([^\]]+)\]$/);
            if (match && match[1] && paramValue !== '' && filters[match[1]] === undefined) {
                filters[match[1]] = paramValue;
            }
        }

        return {
            search: params.get('search') ?? defaults.search ?? '',
            sort: params.get('sort') ?? defaults.sort ?? '',
            dir: params.get('dir') ?? defaults.dir ?? 'desc',
            page: Math.max(1, parseInt(params.get('page') || defaults.page || 1, 10) || 1),
            per_page: Math.max(1, parseInt(params.get('per_page') || defaults.per_page || 25, 10) || 25),
            view_type: params.get('view_type') || defaults.view_type || '',
            modal: params.get('modal') || params.get('action') || null,
            modalId: params.get('id') || null,
            tab: params.get('tab') || null,
            filters,
        };
    }

    /**
     * Met à jour les paramètres d'URL sans recharger la page.
     * @param {object} state
     * @param {object} defaults
     */
    static write(state, defaults = {}) {
        const url = new URL(window.location.href);
        const params = url.searchParams;

        // Nettoyer les paramètres transitoires de modale une fois traités
        params.delete('modal');
        params.delete('action');
        params.delete('id');
        params.delete('tab');

        const syncParam = (key, value, defaultValue = '') => {
            if (value === null || value === undefined || value === '' || String(value) === String(defaultValue)) {
                params.delete(key);
            } else {
                params.set(key, String(value));
            }
        };

        syncParam('search', state.search, '');
        syncParam('sort', state.sort, defaults.sort || '');
        syncParam('dir', state.sort ? state.dir : '', defaults.dir || 'desc');
        syncParam('page', state.page, 1);
        syncParam('per_page', state.per_page, defaults.per_page || 25);
        if (state.view_type !== undefined) {
            syncParam('view_type', state.view_type, defaults.view_type || '');
        }

        if (state.filters && typeof state.filters === 'object') {
            Object.entries(state.filters).forEach(([key, value]) => {
                if (!key) return;
                params.delete(`filters[${key}]`);
                const normalized = Array.isArray(value) ? (value.length > 0 ? value.join(',') : '') : value;
                syncParam(key, normalized, '');
            });
        }

        const nextUrl = `${url.pathname}${params.toString() ? `?${params.toString()}` : ''}${url.hash}`;
        window.history.replaceState({}, '', nextUrl);
    }
}
