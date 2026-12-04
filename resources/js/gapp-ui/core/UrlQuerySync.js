/**
 * Utilitaire stateless de synchronisation entre l'état du tableau (search, sort, dir, page, per_page)
 * et les paramètres d'URL du navigateur (remplace ViewState côté client).
 */
export class UrlQuerySync {
    /**
     * Lit les paramètres initiaux depuis l'URL courante.
     * @param {object} defaults
     * @returns {object}
     */
    static read(defaults = {}) {
        const params = new URLSearchParams(window.location.search);

        return {
            search: params.get('search') ?? defaults.search ?? '',
            sort: params.get('sort') ?? defaults.sort ?? '',
            dir: params.get('dir') ?? defaults.dir ?? 'desc',
            page: Math.max(1, parseInt(params.get('page') || defaults.page || 1, 10) || 1),
            per_page: Math.max(1, parseInt(params.get('per_page') || defaults.per_page || 25, 10) || 25),
            modal: params.get('modal') || null,
            modalId: params.get('id') || null,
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
        params.delete('id');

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

        const nextUrl = `${url.pathname}${params.toString() ? `?${params.toString()}` : ''}${url.hash}`;
        window.history.replaceState({}, '', nextUrl);
    }
}
