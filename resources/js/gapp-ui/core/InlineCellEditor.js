import { HttpClient } from './HttpClient';

/**
 * Adaptateur HTTP stateless pour l'édition inline des cellules du DataGrid V3
 * (chargement des métadonnées et PATCH optimiste avec ETag / If-Match).
 */
export class InlineCellEditor {
    /**
     * Charge les métadonnées d'un champ éditable inline (`type`, `value`, `etag`, `options`).
     * @param {string} urlTemplate
     * @param {number|string} id
     * @param {string} field
     * @returns {Promise<Record<string, any>>}
     */
    static async fetchMeta(urlTemplate, id, field) {
        const url = urlTemplate
            .replace(':id', String(id))
            .replace(':field', encodeURIComponent(field));

        return HttpClient.get(url);
    }

    /**
     * Envoie le patch inline avec vérification optimiste `If-Match`.
     * @param {string} urlTemplate
     * @param {number|string} id
     * @param {string} field
     * @param {any} value
     * @param {string|null} etag
     * @returns {Promise<Record<string, any>>}
     */
    static async patch(urlTemplate, id, field, value, etag = null) {
        const url = urlTemplate.replace(':id', String(id));
        const headers = etag ? { 'If-Match': etag } : {};

        return HttpClient.patch(url, { changes: { [field]: value } }, headers);
    }
}
