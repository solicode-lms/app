/**
 * Synthétiseur Web Audio léger pour les alertes sonores de notifications ActiveUI.
 * Zéro dépendance externe et zéro CDN.
 */
class NotificationSoundPlayer {
    constructor() {
        this.ctx = null;
        this.unlockAttached = false;
        this.silentUnlocked = false;
        this.pendingVariant = null;
        this.audioBlocked = false;
        this.listeners = new Set();
        this._boundUnlock = null;
    }

    onStatusChange(callback) {
        if (typeof callback !== 'function') {
            return () => {};
        }
        this.listeners.add(callback);
        callback({
            blocked: this.audioBlocked,
            hasPending: this.pendingVariant !== null,
        });
        return () => {
            this.listeners.delete(callback);
        };
    }

    notifyListeners() {
        const snapshot = {
            blocked: this.audioBlocked,
            hasPending: this.pendingVariant !== null,
        };
        this.listeners.forEach((cb) => {
            try {
                cb(snapshot);
            } catch (_) {
                // Ignorer les callbacks en erreur
            }
        });
    }

    setBlocked(blocked) {
        if (this.audioBlocked === Boolean(blocked)) {
            return;
        }
        this.audioBlocked = Boolean(blocked);
        this.notifyListeners();
    }

    clearPending() {
        const hadPending = this.pendingVariant !== null;
        this.pendingVariant = null;
        if (this.audioBlocked || hadPending) {
            this.audioBlocked = false;
            this.notifyListeners();
        }
    }

    getContext() {
        if (typeof window === 'undefined') {
            return null;
        }
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) {
            return null;
        }
        if (!this.ctx) {
            try {
                this.ctx = new AudioCtx();
            } catch (_) {
                return null;
            }
        }
        return this.ctx;
    }

    async ensureRunningContext() {
        const ctx = this.getContext();
        if (!ctx) {
            return null;
        }

        if (ctx.state === 'suspended') {
            try {
                await ctx.resume();
            } catch (_) {
                // Autoplay bloqué avant geste utilisateur
            }
        }

        if (ctx.state === 'running' && !this.silentUnlocked) {
            try {
                const buffer = ctx.createBuffer(1, 1, ctx.sampleRate || 22050);
                const source = ctx.createBufferSource();
                source.buffer = buffer;
                source.connect(ctx.destination);
                source.start(0);
                this.silentUnlocked = true;
            } catch (_) {
                // Ignorer si buffer non supporté
            }
        }

        return ctx;
    }

    detachUnlockListeners() {
        if (!this.unlockAttached || !this._boundUnlock || typeof document === 'undefined') {
            return;
        }
        document.removeEventListener('pointerdown', this._boundUnlock, true);
        document.removeEventListener('click', this._boundUnlock, true);
        document.removeEventListener('keydown', this._boundUnlock, true);
        document.removeEventListener('touchstart', this._boundUnlock, true);
        this.unlockAttached = false;
    }

    setupAutoUnlock() {
        if (this.unlockAttached || typeof document === 'undefined') {
            return;
        }
        this.unlockAttached = true;

        this._boundUnlock = async () => {
            const ctx = await this.ensureRunningContext();
            if (!ctx || ctx.state !== 'running') {
                return;
            }

            this.detachUnlockListeners();
            this.setBlocked(false);

            const queued = this.pendingVariant;
            this.pendingVariant = null;
            if (queued) {
                this.playChime(ctx, queued);
                this.notifyListeners();
            }
        };

        const opts = { capture: true, passive: true };
        document.addEventListener('pointerdown', this._boundUnlock, opts);
        document.addEventListener('click', this._boundUnlock, opts);
        document.addEventListener('keydown', this._boundUnlock, opts);
        document.addEventListener('touchstart', this._boundUnlock, opts);
    }

    playTone(ctx, startAt, frequency, duration, gainPeak = 0.22, type = 'sine') {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(frequency, startAt);

        gain.gain.setValueAtTime(0.0001, startAt);
        gain.gain.exponentialRampToValueAtTime(gainPeak, startAt + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, startAt + duration);

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start(startAt);
        osc.stop(startAt + duration + 0.02);
    }

    playChime(ctx, variant = 'normal') {
        const now = ctx.currentTime;
        if (variant === 'alert') {
            this.playTone(ctx, now, 659.25, 0.16, 0.26, 'triangle');
            this.playTone(ctx, now + 0.13, 987.77, 0.2, 0.28, 'triangle');
            this.playTone(ctx, now + 0.38, 659.25, 0.16, 0.26, 'triangle');
            this.playTone(ctx, now + 0.51, 987.77, 0.24, 0.28, 'triangle');
            return;
        }

        this.playTone(ctx, now, 587.33, 0.16, 0.22, 'sine');
        this.playTone(ctx, now + 0.14, 783.99, 0.22, 0.24, 'sine');
    }

    async unlockFromUserGesture(fallbackVariant = 'normal') {
        const ctx = await this.ensureRunningContext();
        if (!ctx || ctx.state !== 'running') {
            this.setupAutoUnlock();
            this.setBlocked(true);
            return false;
        }

        this.detachUnlockListeners();
        const variantToPlay = this.pendingVariant || fallbackVariant;
        this.pendingVariant = null;
        this.setBlocked(false);

        if (variantToPlay) {
            this.playChime(ctx, variantToPlay);
        }
        return true;
    }

    /**
     * Joue un carillon doux ('normal') ou un double carillon d'alerte ('alert').
     * Met le son en attente si la politique autoplay du navigateur bloque encore AudioContext.
     *
     * @param {'normal'|'alert'} variant
     * @param {{ queueIfBlocked?: boolean }} options
     * @returns {Promise<boolean>}
     */
    async play(variant = 'normal', { queueIfBlocked = true } = {}) {
        const ctx = await this.ensureRunningContext();
        if (!ctx || ctx.state !== 'running') {
            if (queueIfBlocked) {
                this.pendingVariant = (this.pendingVariant === 'alert' || variant === 'alert')
                    ? 'alert'
                    : 'normal';
            }
            this.setupAutoUnlock();
            this.setBlocked(true);
            this.notifyListeners();
            return false;
        }

        this.pendingVariant = null;
        this.setBlocked(false);
        this.playChime(ctx, variant);
        return true;
    }
}

export const NotificationSound = new NotificationSoundPlayer();
