import { HttpClient } from './HttpClient';

/**
 * Service de polling stateless V3 pour suivre un traitement asynchrone via `traitement_token`.
 */
export class TraitementPoller {
    /**
     * Lance (si nécessaire) et suit l'état d'un traitement identifié par `token`.
     * @param {string} token
     * @param {object} callbacks
     * @returns {Promise<{ status: string, progress?: number, messageError?: string, label?: string }>}
     */
    static async track(token, callbacks = {}) {
        const {
            startUrl = '/admin/traitement/start',
            statusUrl = '/admin/traitement/status/:token',
            intervalMs = 1500,
            onProgress = null,
            onDone = null,
            onError = null,
        } = callbacks;

        if (!token) {
            return { status: 'done' };
        }

        const resolvedStatusUrl = statusUrl.replace(':token', encodeURIComponent(token));
        let started = false;

        while (true) {
            const state = await HttpClient.get(resolvedStatusUrl);
            const status = String(state?.status || 'unknown');
            const progress = Number(state?.progress ?? 0);
            const label = state?.label || 'Traitement en cours...';

            if (typeof onProgress === 'function') {
                onProgress({ status, progress, label });
            }

            if (status === 'done') {
                if (typeof onDone === 'function') {
                    await onDone(state);
                }
                return state;
            }

            if (status.startsWith('error')) {
                const msg = state?.messageError || 'Erreur pendant le traitement asynchrone.';
                if (typeof onError === 'function') {
                    onError(msg, state);
                }
                throw new Error(msg);
            }

            if (!started) {
                started = true;
                try {
                    await HttpClient.get(startUrl, { token });
                } catch (_) {
                    // Le worker ou la file peut déjà traiter ce jeton.
                }
            }

            await new Promise((resolve) => setTimeout(resolve, intervalMs));
        }
    }
}
