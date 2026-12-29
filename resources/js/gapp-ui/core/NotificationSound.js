/**
 * Synthétiseur Web Audio léger pour les alertes sonores de notifications ActiveUI.
 * Zéro dépendance externe et zéro CDN.
 */
class NotificationSoundPlayer {
    constructor() {
        this.ctx = null;
        this.unlockAttached = false;
    }

    ensureContext() {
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
        if (this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
        return this.ctx;
    }

    setupAutoUnlock() {
        if (this.unlockAttached || typeof document === 'undefined') {
            return;
        }
        this.unlockAttached = true;

        const unlock = () => {
            this.ensureContext();
            document.removeEventListener('pointerdown', unlock, true);
            document.removeEventListener('keydown', unlock, true);
        };

        document.addEventListener('pointerdown', unlock, true);
        document.addEventListener('keydown', unlock, true);
    }

    playTone(ctx, startAt, frequency, duration, gainPeak = 0.12, type = 'sine') {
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

    /**
     * Joue un carillon doux ('normal') ou un double carillon d'alerte ('alert').
     *
     * @param {'normal'|'alert'} variant
     */
    play(variant = 'normal') {
        const ctx = this.ensureContext();
        if (!ctx || ctx.state === 'suspended') {
            return false;
        }

        const now = ctx.currentTime;
        if (variant === 'alert') {
            this.playTone(ctx, now, 659.25, 0.16, 0.14, 'triangle');
            this.playTone(ctx, now + 0.13, 987.77, 0.2, 0.15, 'triangle');
            this.playTone(ctx, now + 0.38, 659.25, 0.16, 0.14, 'triangle');
            this.playTone(ctx, now + 0.51, 987.77, 0.24, 0.15, 'triangle');
            return true;
        }

        this.playTone(ctx, now, 587.33, 0.16, 0.11, 'sine');
        this.playTone(ctx, now + 0.14, 783.99, 0.22, 0.12, 'sine');
        return true;
    }
}

export const NotificationSound = new NotificationSoundPlayer();
