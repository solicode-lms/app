/**
 * Synthétiseur Web Audio amplifié + secours WAV PCM en mémoire pour ActiveUI.
 * Zéro dépendance externe et zéro CDN.
 */
class NotificationSoundPlayer {
    constructor() {
        this.ctx = null;
        this.masterGain = null;
        this.compressor = null;
        this.unlockAttached = false;
        this.silentUnlocked = false;
        this.pendingVariant = null;
        this.audioBlocked = false;
        this.volume = 100;
        this.listeners = new Set();
        this._boundUnlock = null;
        this._wavUrls = {};
        this._fallbackAudioUnlocked = false;
    }

    onStatusChange(callback) {
        if (typeof callback !== 'function') {
            return () => {};
        }
        this.listeners.add(callback);
        callback({
            blocked: this.audioBlocked,
            hasPending: this.pendingVariant !== null,
            volume: this.volume,
        });
        return () => {
            this.listeners.delete(callback);
        };
    }

    notifyListeners() {
        const snapshot = {
            blocked: this.audioBlocked,
            hasPending: this.pendingVariant !== null,
            volume: this.volume,
        };
        this.listeners.forEach((cb) => {
            try {
                cb(snapshot);
            } catch (_) {
                // Ignorer les callbacks en erreur
            }
        });
    }

    normalizeVolume(percent) {
        const parsed = Number(percent);
        if (!Number.isFinite(parsed)) {
            return 100;
        }
        return Math.max(0, Math.min(100, Math.round(parsed)));
    }

    getVolume() {
        return this.volume;
    }

    getGainFactor() {
        if (this.volume <= 0) {
            return 0;
        }
        // Courbe perceptive amplifiée (jusqu'à 1.45 avant le compresseur anti-saturation)
        return Math.pow(this.volume / 100, 1.35) * 1.45;
    }

    setVolume(percent) {
        const safe = this.normalizeVolume(percent);
        this.volume = safe;
        if (this.masterGain && this.ctx) {
            try {
                this.masterGain.gain.setValueAtTime(this.getGainFactor(), this.ctx.currentTime);
            } catch (_) {
                // Ignorer
            }
        }
        this.notifyListeners();
        return safe;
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
                this.masterGain = null;
                this.compressor = null;
            } catch (_) {
                return null;
            }
        }
        return this.ctx;
    }

    ensureMasterChain(ctx) {
        if (!ctx) {
            return null;
        }
        if (this.masterGain && this.compressor) {
            try {
                this.masterGain.gain.setValueAtTime(this.getGainFactor(), ctx.currentTime);
            } catch (_) {
                // Ignorer
            }
            return this.masterGain;
        }

        try {
            const masterGain = ctx.createGain();
            masterGain.gain.setValueAtTime(this.getGainFactor(), ctx.currentTime);

            if (typeof ctx.createDynamicsCompressor === 'function') {
                const compressor = ctx.createDynamicsCompressor();
                compressor.threshold.setValueAtTime(-14, ctx.currentTime);
                compressor.knee.setValueAtTime(12, ctx.currentTime);
                compressor.ratio.setValueAtTime(6, ctx.currentTime);
                compressor.attack.setValueAtTime(0.003, ctx.currentTime);
                compressor.release.setValueAtTime(0.15, ctx.currentTime);

                masterGain.connect(compressor);
                compressor.connect(ctx.destination);
                this.compressor = compressor;
            } else {
                masterGain.connect(ctx.destination);
            }

            this.masterGain = masterGain;
            return masterGain;
        } catch (_) {
            return ctx.destination;
        }
    }

    buildSilentWavUrl() {
        if (this._wavUrls.silent) {
            return this._wavUrls.silent;
        }
        const url = this.encodeMonoWavUrl(new Float32Array(128), 22050);
        this._wavUrls.silent = url;
        return url;
    }

    buildChimeWavUrl(variant = 'normal') {
        const key = variant === 'alert' ? 'alert' : 'normal';
        if (this._wavUrls[key]) {
            return this._wavUrls[key];
        }

        const sampleRate = 22050;
        const notes = key === 'alert'
            ? [
                { start: 0.0, freq: 659.25, dur: 0.16, amp: 0.65 },
                { start: 0.13, freq: 987.77, dur: 0.22, amp: 0.72 },
                { start: 0.36, freq: 659.25, dur: 0.16, amp: 0.65 },
                { start: 0.49, freq: 987.77, dur: 0.26, amp: 0.72 },
            ]
            : [
                { start: 0.0, freq: 587.33, dur: 0.18, amp: 0.58 },
                { start: 0.14, freq: 880.0, dur: 0.26, amp: 0.64 },
            ];

        const totalDuration = key === 'alert' ? 0.78 : 0.44;
        const totalSamples = Math.ceil(sampleRate * totalDuration);
        const samples = new Float32Array(totalSamples);

        notes.forEach((note) => {
            const startIdx = Math.floor(note.start * sampleRate);
            const len = Math.floor(note.dur * sampleRate);
            const attackSamples = Math.max(1, Math.floor(0.012 * sampleRate));

            for (let i = 0; i < len && (startIdx + i) < totalSamples; i += 1) {
                const t = i / sampleRate;
                const env = i < attackSamples
                    ? (i / attackSamples)
                    : Math.pow(1 - (i / len), 1.4);
                const fundamental = Math.sin(2 * Math.PI * note.freq * t);
                const harmonic = 0.35 * Math.sin(2 * Math.PI * (note.freq * 2) * t);
                samples[startIdx + i] += note.amp * env * (fundamental + harmonic);
            }
        });

        for (let i = 0; i < totalSamples; i += 1) {
            samples[i] = Math.max(-0.95, Math.min(0.95, samples[i]));
        }

        const url = this.encodeMonoWavUrl(samples, sampleRate);
        this._wavUrls[key] = url;
        return url;
    }

    encodeMonoWavUrl(samples, sampleRate) {
        if (typeof Blob === 'undefined' || typeof URL === 'undefined' || typeof URL.createObjectURL !== 'function') {
            return '';
        }

        const dataSize = samples.length * 2;
        const buffer = new ArrayBuffer(44 + dataSize);
        const view = new DataView(buffer);

        const writeString = (offset, str) => {
            for (let i = 0; i < str.length; i += 1) {
                view.setUint8(offset + i, str.charCodeAt(i));
            }
        };

        writeString(0, 'RIFF');
        view.setUint32(4, 36 + dataSize, true);
        writeString(8, 'WAVE');
        writeString(12, 'fmt ');
        view.setUint32(16, 16, true);
        view.setUint16(20, 1, true);
        view.setUint16(22, 1, true);
        view.setUint32(24, sampleRate, true);
        view.setUint32(28, sampleRate * 2, true);
        view.setUint16(32, 2, true);
        view.setUint16(34, 16, true);
        writeString(36, 'data');
        view.setUint32(40, dataSize, true);

        let offset = 44;
        for (let i = 0; i < samples.length; i += 1) {
            const s = Math.max(-1, Math.min(1, samples[i]));
            view.setInt16(offset, s < 0 ? s * 0x8000 : s * 0x7fff, true);
            offset += 2;
        }

        return URL.createObjectURL(new Blob([buffer], { type: 'audio/wav' }));
    }

    async unlockFallbackAudio() {
        if (this._fallbackAudioUnlocked || typeof window === 'undefined' || typeof window.Audio !== 'function') {
            return;
        }
        try {
            const silentUrl = this.buildSilentWavUrl();
            if (!silentUrl) {
                return;
            }
            const audio = new window.Audio(silentUrl);
            audio.volume = 0.01;
            await audio.play();
            this._fallbackAudioUnlocked = true;
        } catch (_) {
            // Autoplay encore bloqué avant geste utilisateur
        }
    }

    async playHtmlAudioFallback(variant = 'normal') {
        if (this.volume <= 0 || typeof window === 'undefined' || typeof window.Audio !== 'function') {
            return false;
        }

        try {
            const url = this.buildChimeWavUrl(variant);
            if (!url) {
                return false;
            }
            const audio = new window.Audio(url);
            audio.volume = Math.max(0, Math.min(1, this.volume / 100));
            await audio.play();
            return true;
        } catch (_) {
            return false;
        }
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
            this.unlockFallbackAudio();
            if (!ctx || ctx.state !== 'running') {
                return;
            }

            this.detachUnlockListeners();
            this.setBlocked(false);

            const queued = this.pendingVariant;
            this.pendingVariant = null;
            if (queued && this.volume > 0) {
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

    playTone(ctx, destination, startAt, frequency, duration, gainPeak = 0.6, type = 'triangle') {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(frequency, startAt);

        gain.gain.setValueAtTime(0.0001, startAt);
        gain.gain.exponentialRampToValueAtTime(gainPeak, startAt + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, startAt + duration);

        osc.connect(gain);
        gain.connect(destination);

        osc.start(startAt);
        osc.stop(startAt + duration + 0.025);
    }

    playChime(ctx, variant = 'normal') {
        if (this.volume <= 0) {
            return;
        }

        const destination = this.ensureMasterChain(ctx) || ctx.destination;
        const now = ctx.currentTime;

        if (variant === 'alert') {
            this.playTone(ctx, destination, now, 659.25, 0.16, 0.72, 'triangle');
            this.playTone(ctx, destination, now, 1318.5, 0.14, 0.28, 'sine');
            this.playTone(ctx, destination, now + 0.13, 987.77, 0.22, 0.78, 'triangle');
            this.playTone(ctx, destination, now + 0.13, 1975.54, 0.18, 0.30, 'sine');
            this.playTone(ctx, destination, now + 0.36, 659.25, 0.16, 0.72, 'triangle');
            this.playTone(ctx, destination, now + 0.36, 1318.5, 0.14, 0.28, 'sine');
            this.playTone(ctx, destination, now + 0.49, 987.77, 0.26, 0.78, 'triangle');
            this.playTone(ctx, destination, now + 0.49, 1975.54, 0.22, 0.30, 'sine');
            return;
        }

        this.playTone(ctx, destination, now, 587.33, 0.18, 0.62, 'triangle');
        this.playTone(ctx, destination, now, 1174.66, 0.15, 0.24, 'sine');
        this.playTone(ctx, destination, now + 0.14, 880.0, 0.26, 0.68, 'triangle');
        this.playTone(ctx, destination, now + 0.14, 1760.0, 0.22, 0.26, 'sine');
    }

    async unlockFromUserGesture(fallbackVariant = 'normal') {
        const ctx = await this.ensureRunningContext();
        await this.unlockFallbackAudio();
        if (!ctx || ctx.state !== 'running') {
            this.setupAutoUnlock();
            this.setBlocked(true);
            return false;
        }

        this.detachUnlockListeners();
        const variantToPlay = this.pendingVariant || fallbackVariant;
        this.pendingVariant = null;
        this.setBlocked(false);

        if (variantToPlay && this.volume > 0) {
            this.playChime(ctx, variantToPlay);
        }
        return true;
    }

    /**
     * Joue un carillon fort ('normal') ou un double carillon d'alerte ('alert').
     * Bascule sur le lecteur WAV de secours si AudioContext est suspendu en arrière-plan.
     *
     * @param {'normal'|'alert'} variant
     * @param {{ queueIfBlocked?: boolean }} options
     * @returns {Promise<boolean>}
     */
    async play(variant = 'normal', { queueIfBlocked = true } = {}) {
        if (this.volume <= 0) {
            this.pendingVariant = null;
            this.setBlocked(false);
            return true;
        }

        const ctx = await this.ensureRunningContext();
        if (ctx && ctx.state === 'running') {
            this.pendingVariant = null;
            this.setBlocked(false);
            this.playChime(ctx, variant);
            return true;
        }

        const playedViaFallback = await this.playHtmlAudioFallback(variant);
        if (playedViaFallback) {
            this.pendingVariant = null;
            this.setBlocked(false);
            return true;
        }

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
}

export const NotificationSound = new NotificationSoundPlayer();
