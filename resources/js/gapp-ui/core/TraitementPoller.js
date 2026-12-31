import { HttpClient } from './HttpClient';

/**
 * Service de polling stateless V3 pour suivre un traitement asynchrone via `traitement_token`.
 */
export class TraitementPoller {
    static _active = new Map();

    static _emitGlobal(detail) {
        if (typeof window !== 'undefined' && typeof window.dispatchEvent === 'function') {
            window.dispatchEvent(new CustomEvent('gapp:job-progress', { detail }));
        }
    }

    /**
     * Lance (si nécessaire) et suit l'état d'un traitement identifié par `token`.
     * Déduplique les appels concurrents sur le même `token` pour éviter un double `/start`
     * et diffuse l'avancement globalement via l'événement `gapp:job-progress`.
     *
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

        const existing = TraitementPoller._active.get(token);
        if (existing) {
            existing.listeners.push({ onProgress, onDone, onError });
            if (existing.lastState && typeof onProgress === 'function') {
                onProgress(existing.lastState);
            }
            return existing.promise;
        }

        const entry = {
            listeners: [{ onProgress, onDone, onError }],
            lastState: { status: 'pending', progress: 0, label: 'Traitement en cours...' },
            promise: null,
        };

        const run = async () => {
            const resolvedStatusUrl = statusUrl.replace(':token', encodeURIComponent(token));
            let started = false;

            TraitementPoller._emitGlobal({
                token,
                active: true,
                status: 'pending',
                progress: 0,
                label: 'Traitement en cours...',
                done: false,
                error: null,
            });

            try {
                while (true) {
                    const state = await HttpClient.get(resolvedStatusUrl);
                    const status = String(state?.status || 'unknown');
                    const progress = Math.max(0, Math.min(100, Number(state?.progress ?? 0)));
                    const label = state?.label || 'Traitement en cours...';
                    entry.lastState = { status, progress, label };

                    entry.listeners.forEach((l) => {
                        if (typeof l.onProgress === 'function') {
                            l.onProgress({ status, progress, label });
                        }
                    });

                    TraitementPoller._emitGlobal({
                        token,
                        active: status !== 'done' && !status.startsWith('error'),
                        status,
                        progress,
                        label,
                        done: status === 'done',
                        error: null,
                    });

                    if (status === 'done') {
                        for (const l of entry.listeners) {
                            if (typeof l.onDone === 'function') {
                                await l.onDone(state);
                            }
                        }
                        return state;
                    }

                    if (status.startsWith('error')) {
                        const msg = state?.messageError || 'Erreur pendant le traitement asynchrone.';
                        TraitementPoller._emitGlobal({
                            token,
                            active: false,
                            status,
                            progress,
                            label,
                            done: false,
                            error: msg,
                        });
                        entry.listeners.forEach((l) => {
                            if (typeof l.onError === 'function') {
                                l.onError(msg, state);
                            }
                        });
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
            } finally {
                TraitementPoller._active.delete(token);
            }
        };

        entry.promise = run();
        TraitementPoller._active.set(token, entry);

        return entry.promise;
    }
}
