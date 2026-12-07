/**
 * Contrôleur de rafraîchissement automatique résilient pour dataGrid V3.
 * - Utilise un setTimeout récursif (zéro chevauchement de requêtes).
 * - Suspend le polling lorsque l'onglet est caché (visibilitychange) ou qu'une interaction UI est active.
 * - Déclenche un rafraîchissement immédiat au retour sur l'onglet si le délai est écoulé.
 * - Applique un backoff exponentiel sur erreur réseau et s'arrête sur session expirée (401/419).
 */
export class AutoRefreshController {
    constructor({ intervalMs, onTick, shouldPause } = {}) {
        this.baseIntervalMs = Number(intervalMs) > 0 ? Number(intervalMs) : 0;
        this.currentDelayMs = this.baseIntervalMs;
        this.onTick = onTick;
        this.shouldPause = shouldPause;
        this.timerId = null;
        this.inFlight = false;
        this.stopped = false;
        this.errorCount = 0;
        this.lastActivityAt = Date.now();

        this._onVisibilityOrFocus = () => this.handleVisibilityOrFocus();
    }

    start() {
        if (this.baseIntervalMs <= 0) {
            return;
        }
        this.stopped = false;
        this.lastActivityAt = Date.now();
        document.addEventListener('visibilitychange', this._onVisibilityOrFocus);
        window.addEventListener('focus', this._onVisibilityOrFocus);
        this.scheduleNext(this.baseIntervalMs);
    }

    setIntervalMs(intervalMs) {
        const next = Number(intervalMs) > 0 ? Number(intervalMs) : 0;
        if (next === this.baseIntervalMs) {
            return;
        }
        this.baseIntervalMs = next;
        this.currentDelayMs = next;
        if (next <= 0) {
            this.destroy();
        }
    }

    markSynced() {
        this.lastActivityAt = Date.now();
        this.errorCount = 0;
        this.currentDelayMs = this.baseIntervalMs;
        if (!this.stopped && !this.inFlight && this.baseIntervalMs > 0) {
            this.scheduleNext(this.baseIntervalMs);
        }
    }

    handleVisibilityOrFocus() {
        if (this.stopped || this.baseIntervalMs <= 0 || document.hidden) {
            return;
        }

        const elapsed = Date.now() - this.lastActivityAt;
        if (elapsed >= this.baseIntervalMs) {
            this.clearTimer();
            this.runTick();
        } else {
            this.scheduleNext(Math.max(250, this.baseIntervalMs - elapsed));
        }
    }

    clearTimer() {
        if (this.timerId !== null) {
            clearTimeout(this.timerId);
            this.timerId = null;
        }
    }

    scheduleNext(delayMs) {
        this.clearTimer();
        if (this.stopped || this.baseIntervalMs <= 0) {
            return;
        }
        this.timerId = setTimeout(() => {
            this.timerId = null;
            this.runTick();
        }, Math.max(500, delayMs));
    }

    async runTick() {
        if (this.stopped || this.inFlight || this.baseIntervalMs <= 0) {
            return;
        }

        if (document.hidden || (typeof this.shouldPause === 'function' && this.shouldPause())) {
            this.scheduleNext(this.baseIntervalMs);
            return;
        }

        this.inFlight = true;
        this.lastActivityAt = Date.now();

        try {
            if (typeof this.onTick === 'function') {
                await this.onTick();
            }
            this.errorCount = 0;
            this.currentDelayMs = this.baseIntervalMs;
        } catch (error) {
            const status = Number(error?.status || 0);
            if (status === 401 || status === 419) {
                this.destroy();
                return;
            }
            this.errorCount += 1;
            this.currentDelayMs = Math.min(60000, this.baseIntervalMs * Math.pow(2, this.errorCount));
        } finally {
            this.inFlight = false;
            this.lastActivityAt = Date.now();
            if (!this.stopped) {
                this.scheduleNext(this.currentDelayMs);
            }
        }
    }

    destroy() {
        this.stopped = true;
        this.clearTimer();
        document.removeEventListener('visibilitychange', this._onVisibilityOrFocus);
        window.removeEventListener('focus', this._onVisibilityOrFocus);
    }
}
