import Alpine from 'alpinejs';
import { NotificationSound } from './gapp-ui/core/NotificationSound';
import { normalizeNotificationText } from './gapp-ui/core/Notifier';
import { registerAlpineCrud } from './gapp-ui/registerAlpineCrud';
import { registerVsDirectives } from './vs-directives/registerVsDirectives';
import { permissionsMatrix } from './pkg-autorisation/permissionsMatrix';
import { iaPromptWorkspace } from './pkg-qcm/iaPromptModal';

const THEME_STORAGE_KEY = 'activeui-theme';
const SIDEBAR_STORAGE_KEY = 'activeui-sidebar-collapsed';
const ERROR_HISTORY_STORAGE_KEY = 'activeui-error-history';
const MAX_ERROR_HISTORY_ITEMS = 25;
const DEFAULT_TOAST_DURATION_MS = 4200;
const DEFAULT_DANGER_TOAST_DURATION_MS = 8000;
const RESUME_TOAST_MIN_MS = 2500;
const VALID_THEMES = ['indigo', 'dark'];
const VALID_SYSCOLOR_SLUGS = [
    'primary', 'secondary', 'success', 'info', 'warning', 'danger',
    'light', 'dark', 'indigo', 'purple', 'pink', 'red', 'orange',
    'yellow', 'green', 'teal', 'cyan', 'white', 'gray', 'gray-dark', 'blue',
];
const SYSCOLOR_HEX_TO_SLUG = {
    '#007bff': 'primary',
    '#6c757d': 'secondary',
    '#28a745': 'success',
    '#17a2b8': 'info',
    '#ffc107': 'warning',
    '#dc3545': 'danger',
    '#f8f9fa': 'light',
    '#343a40': 'dark',
    '#6610f2': 'indigo',
    '#6f42c1': 'purple',
    '#e83e8c': 'pink',
    '#ff0000': 'red',
    '#fd7e14': 'orange',
    '#20c997': 'teal',
    '#ffffff': 'white',
    '#fff': 'white',
    '#000000': 'dark',
    '#000': 'dark',
};

function normalizeThemeName(name) {
    if (name === 'vscode-dark') {
        return 'dark';
    }
    return VALID_THEMES.includes(name) ? name : 'indigo';
}

function resolveInitialTheme() {
    try {
        const stored = window.localStorage.getItem(THEME_STORAGE_KEY);
        if (stored) {
            return normalizeThemeName(stored);
        }
    } catch (_) {
        // Ignorer les erreurs de stockage privé
    }
    return 'indigo';
}

function resolveInitialSidebarCollapsed() {
    try {
        return window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
    } catch (_) {
        return false;
    }
}

function loadErrorHistory() {
    try {
        const raw = window.sessionStorage.getItem(ERROR_HISTORY_STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        if (!Array.isArray(parsed)) return [];
        return parsed
            .filter((item) => item && typeof item === 'object' && item.message)
            .slice(0, MAX_ERROR_HISTORY_ITEMS);
    } catch (_) {
        return [];
    }
}

function saveErrorHistory(items) {
    try {
        window.sessionStorage.setItem(
            ERROR_HISTORY_STORAGE_KEY,
            JSON.stringify((Array.isArray(items) ? items : []).slice(0, MAX_ERROR_HISTORY_ITEMS))
        );
    } catch (_) {
        // Ignorer les erreurs de stockage privé
    }
}

function normalizeSearchText(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

window.Alpine = Alpine;

Alpine.store('activeUi', {
    themes: [
        { id: 'indigo', label: 'Indigo', swatch: '#4f46e5', icon: 'fas fa-circle' },
        { id: 'dark', label: 'Sombre', swatch: '#0f172a', icon: 'fas fa-moon' },
    ],
    theme: resolveInitialTheme(),
    sidebarCollapsed: resolveInitialSidebarCollapsed(),
    mobileSidebarOpen: false,
    modalStack: [],
    modalMeta: {},
    toasts: [],
    errorHistory: loadErrorHistory(),
    _toastSeq: 0,

    get unreadErrorCount() {
        return this.errorHistory.filter((item) => Boolean(item.unread)).length;
    },

    init() {
        this.applyTheme(this.theme);
        this.applySidebarCollapsed(this.sidebarCollapsed);

        if (typeof window !== 'undefined') {
            window.requestAnimationFrame(() => {
                document.documentElement.classList.add('aui-shell-ready');
            });

            window.addEventListener('keydown', (event) => {
                if ((event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey && event.key.toLowerCase() === 'b') {
                    const tag = (event.target?.tagName || '').toLowerCase();
                    if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) {
                        return;
                    }
                    event.preventDefault();
                    if (window.innerWidth >= 1024) {
                        this.toggleSidebar();
                    } else {
                        this.toggleMobileSidebar();
                    }
                }
            });
        }
    },

    applySidebarCollapsed(collapsed) {
        const next = Boolean(collapsed);
        this.sidebarCollapsed = next;
        if (next) {
            document.documentElement.setAttribute('data-sidebar-collapsed', '1');
        } else {
            document.documentElement.removeAttribute('data-sidebar-collapsed');
        }
        try {
            window.localStorage.setItem(SIDEBAR_STORAGE_KEY, next ? '1' : '0');
        } catch (_) {
            // Ignorer
        }
    },

    setSidebarCollapsed(collapsed) {
        this.applySidebarCollapsed(collapsed);
    },

    applyTheme(name) {
        const safeTheme = normalizeThemeName(name);
        this.theme = safeTheme;
        document.documentElement.setAttribute('data-theme', safeTheme);
        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, safeTheme);
        } catch (_) {
            // Ignorer
        }
    },

    setTheme(name) {
        this.applyTheme(name);
    },

    sysColorSlug(slugOrHex, fallback = 'secondary') {
        if (slugOrHex === null || slugOrHex === undefined) {
            return fallback;
        }
        const raw = String(slugOrHex).trim().toLowerCase();
        if (!raw) {
            return fallback;
        }
        if (VALID_SYSCOLOR_SLUGS.includes(raw)) {
            return raw;
        }
        if (SYSCOLOR_HEX_TO_SLUG[raw]) {
            return SYSCOLOR_HEX_TO_SLUG[raw];
        }
        const normalized = raw.replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '');
        if (VALID_SYSCOLOR_SLUGS.includes(normalized)) {
            return normalized;
        }
        return fallback;
    },

    toggleSidebar() {
        this.applySidebarCollapsed(!this.sidebarCollapsed);
    },

    toggleMobileSidebar() {
        this.mobileSidebarOpen = !this.mobileSidebarOpen;
    },

    setModalMeta(id, patch = {}) {
        if (!id || !patch || typeof patch !== 'object') return;
        const prev = this.modalMeta[id] || {};
        this.modalMeta = {
            ...this.modalMeta,
            [id]: { ...prev, ...patch },
        };
    },

    getModalMeta(id) {
        return (id && this.modalMeta[id]) ? this.modalMeta[id] : {};
    },

    openModal(id, options = {}) {
        if (!id) return;
        if (options && typeof options === 'object' && Object.keys(options).length > 0) {
            this.setModalMeta(id, options);
        }
        this.modalStack = this.modalStack.filter((item) => item !== id);
        this.modalStack.push(id);
    },

    closeModal(id) {
        if (!id) return;
        const wasOpen = this.modalStack.includes(id);
        this.modalStack = this.modalStack.filter((item) => item !== id);
        if (this.modalMeta[id]) {
            this.setModalMeta(id, { loading: false, fullscreen: false });
        }
        if (wasOpen && typeof document !== 'undefined') {
            const modalEl = document.querySelector(`[data-aui-modal-name="${id.replace(/"/g, '\\"')}"]`);
            if (modalEl) {
                modalEl.dispatchEvent(new CustomEvent('gapp:modal-closed', { bubbles: false }));
            }
        }
    },

    closeTopModal() {
        if (this.modalStack.length === 0) return;
        const topId = this.modalStack[this.modalStack.length - 1];
        this.closeModal(topId);
    },

    isModalOpen(id) {
        return this.modalStack.includes(id);
    },

    isTopModal(id) {
        return this.modalStack.length > 0 && this.modalStack[this.modalStack.length - 1] === id;
    },

    modalZIndex(id) {
        const index = this.modalStack.indexOf(id);
        return 50 + Math.max(0, index) * 10;
    },

    notify({ type = 'info', title = '', message = '', details = '', duration } = {}) {
        const id = ++this._toastSeq;
        const normalizedType = type === 'error' ? 'danger' : type;
        const resolvedTitle = title || (normalizedType === 'danger' ? 'Erreur' : '');
        const resolvedDuration = duration === undefined
            ? (normalizedType === 'danger' ? DEFAULT_DANGER_TOAST_DURATION_MS : DEFAULT_TOAST_DURATION_MS)
            : Number(duration);
        const safeMessage = normalizeNotificationText(message);
        const safeDetails = normalizeNotificationText(details);

        const toast = {
            id,
            type: normalizedType,
            title: resolvedTitle,
            message: safeMessage,
            details: safeDetails,
            duration: resolvedDuration,
            remainingMs: resolvedDuration,
            startedAt: null,
            timerId: null,
            hovered: false,
            pinned: false,
        };

        this.toasts.push(toast);

        if (normalizedType === 'danger') {
            const historyEntry = {
                id: `err-${Date.now()}-${id}`,
                type: 'danger',
                title: resolvedTitle || 'Erreur',
                message: safeMessage,
                details: safeDetails,
                url: typeof window !== 'undefined' ? window.location.pathname : '',
                timestamp: new Date().toLocaleTimeString('fr-FR', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                }),
                unread: true,
            };
            this.errorHistory = [historyEntry, ...this.errorHistory].slice(0, MAX_ERROR_HISTORY_ITEMS);
            saveErrorHistory(this.errorHistory);
        }

        this._scheduleToastTimer(toast);
    },

    _scheduleToastTimer(toast, delayMs = null) {
        if (!toast) return;
        if (toast.timerId !== null) {
            window.clearTimeout(toast.timerId);
            toast.timerId = null;
        }

        const ms = delayMs !== null ? Number(delayMs) : Number(toast.remainingMs);
        if (toast.pinned || toast.hovered || !(ms > 0)) {
            toast.startedAt = null;
            return;
        }

        toast.remainingMs = ms;
        toast.startedAt = Date.now();
        toast.timerId = window.setTimeout(() => this.dismissToast(toast.id), ms);
    },

    pauseToast(id) {
        const toast = this.toasts.find((item) => item.id === id);
        if (!toast) return;

        if (toast.timerId !== null) {
            window.clearTimeout(toast.timerId);
            toast.timerId = null;
            if (toast.startedAt !== null) {
                const elapsed = Date.now() - toast.startedAt;
                toast.remainingMs = Math.max(0, toast.remainingMs - elapsed);
            }
            toast.startedAt = null;
        }
        toast.hovered = true;
    },

    resumeToast(id) {
        const toast = this.toasts.find((item) => item.id === id);
        if (!toast) return;

        toast.hovered = false;
        if (toast.pinned || !(toast.duration > 0)) {
            return;
        }

        const nextDelay = Math.max(toast.remainingMs || 0, RESUME_TOAST_MIN_MS);
        this._scheduleToastTimer(toast, nextDelay);
    },

    togglePinToast(id) {
        const toast = this.toasts.find((item) => item.id === id);
        if (!toast) return;

        toast.pinned = !toast.pinned;
        if (toast.pinned) {
            if (toast.timerId !== null) {
                window.clearTimeout(toast.timerId);
                toast.timerId = null;
                if (toast.startedAt !== null) {
                    const elapsed = Date.now() - toast.startedAt;
                    toast.remainingMs = Math.max(0, toast.remainingMs - elapsed);
                }
                toast.startedAt = null;
            }
            return;
        }

        if (!toast.hovered && toast.duration > 0) {
            const nextDelay = Math.max(toast.remainingMs || 0, RESUME_TOAST_MIN_MS);
            this._scheduleToastTimer(toast, nextDelay);
        }
    },

    dismissToast(id) {
        const toast = this.toasts.find((item) => item.id === id);
        if (toast && toast.timerId !== null) {
            window.clearTimeout(toast.timerId);
            toast.timerId = null;
        }
        this.toasts = this.toasts.filter((item) => item.id !== id);
    },

    openErrorHistory() {
        this.errorHistory = this.errorHistory.map((item) => ({ ...item, unread: false }));
        saveErrorHistory(this.errorHistory);
        this.openModal('activeui-error-history');
    },

    removeErrorHistoryItem(id) {
        this.errorHistory = this.errorHistory.filter((item) => item.id !== id);
        saveErrorHistory(this.errorHistory);
    },

    clearErrorHistory() {
        this.errorHistory = [];
        saveErrorHistory(this.errorHistory);
    },

    copyText(text) {
        const content = String(text ?? '');
        if (!content || typeof navigator === 'undefined') return Promise.resolve(false);

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(content).then(() => true).catch(() => false);
        }

        try {
            const textarea = document.createElement('textarea');
            textarea.value = content;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            const ok = document.execCommand('copy');
            document.body.removeChild(textarea);
            return Promise.resolve(Boolean(ok));
        } catch (_) {
            return Promise.resolve(false);
        }
    },

    toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    },
});

Alpine.data('auiModal', (name, defaults = {}) => ({
    id: name,
    defaultTitle: defaults?.title ?? '',
    defaultSubtitle: defaults?.subtitle ?? '',

    get meta() {
        return Alpine.store('activeUi').getModalMeta(this.id);
    },

    get resolvedTitle() {
        return this.meta.title !== undefined && this.meta.title !== null && this.meta.title !== ''
            ? this.meta.title
            : this.defaultTitle;
    },

    get resolvedSubtitle() {
        return this.meta.subtitle !== undefined && this.meta.subtitle !== null
            ? this.meta.subtitle
            : this.defaultSubtitle;
    },

    get isLoading() {
        return Boolean(this.meta.loading);
    },

    get fullscreen() {
        return Boolean(this.meta.fullscreen);
    },

    set fullscreen(val) {
        Alpine.store('activeUi').setModalMeta(this.id, { fullscreen: Boolean(val) });
    },

    get isOpen() {
        return Alpine.store('activeUi').isModalOpen(this.id);
    },

    get zIndex() {
        return Alpine.store('activeUi').modalZIndex(this.id);
    },

    close() {
        Alpine.store('activeUi').closeModal(this.id);
    },

    onEscape() {
        if (Alpine.store('activeUi').isTopModal(this.id)) {
            this.close();
        }
    },
}));

Alpine.data('auiSelect', (config = {}) => ({
    options: Array.isArray(config.options) ? config.options : [],
    multiple: Boolean(config.multiple),
    clearable: config.clearable !== false,
    disabled: Boolean(config.disabled),
    placeholder: config.placeholder || 'Choisir une option...',
    searchPlaceholder: config.searchPlaceholder || 'Filtrer...',
    emptyText: config.emptyText || 'Aucun résultat',
    open: false,
    search: '',
    highlightedIndex: 0,
    selected: config.multiple
        ? (Array.isArray(config.value) ? config.value.map(String) : [])
        : (config.value !== null && config.value !== undefined && config.value !== '' ? String(config.value) : ''),

    get filteredOptions() {
        const q = normalizeSearchText(this.search);
        if (!q) return this.options;

        return this.options.filter((opt) => {
            const haystack = normalizeSearchText(`${opt.label ?? ''} ${opt.description ?? ''}`);
            return haystack.includes(q);
        });
    },

    get selectedOption() {
        if (this.multiple) return null;
        return this.options.find((opt) => String(opt.value) === String(this.selected)) || null;
    },

    get selectedOptions() {
        if (!this.multiple) return [];
        const set = new Set(this.selected.map(String));
        return this.options.filter((opt) => set.has(String(opt.value)));
    },

    get hasSelection() {
        return this.multiple ? this.selected.length > 0 : this.selected !== '';
    },

    isSelected(val) {
        const key = String(val);
        return this.multiple ? this.selected.includes(key) : String(this.selected) === key;
    },

    setOptions(nextOptions = []) {
        this.options = Array.isArray(nextOptions)
            ? nextOptions.map((item) => ({
                value: String(item.value ?? item.id ?? ''),
                label: String(item.label ?? item.name ?? item.nom ?? item.value ?? item.id ?? ''),
                description: item.description ? String(item.description) : null,
                color: item.color ? String(item.color) : null,
            }))
            : [];
    },

    setValue(nextValue) {
        if (this.multiple) {
            this.selected = Array.isArray(nextValue) ? nextValue.map(String) : [];
        } else {
            this.selected = nextValue !== null && nextValue !== undefined && nextValue !== '' ? String(nextValue) : '';
        }
    },

    toggle() {
        if (this.disabled) return;
        this.open ? this.close() : this.openMenu();
    },

    openMenu() {
        if (this.disabled) return;
        this.open = true;
        this.highlightedIndex = 0;
        this.$nextTick(() => {
            this.$refs.searchInput?.focus();
        });
    },

    close() {
        this.open = false;
        this.search = '';
        this.highlightedIndex = 0;
    },

    choose(option) {
        if (!option || this.disabled) return;
        const val = String(option.value);

        if (this.multiple) {
            if (this.selected.includes(val)) {
                this.selected = this.selected.filter((item) => item !== val);
            } else {
                this.selected = [...this.selected, val];
            }
            this.$refs.searchInput?.focus();
        } else {
            this.selected = val;
            this.close();
        }

        this.$dispatch('aui-select-change', { value: this.selected, option });
    },

    removeTag(val) {
        if (this.disabled || !this.multiple) return;
        const key = String(val);
        this.selected = this.selected.filter((item) => item !== key);
        this.$dispatch('aui-select-change', { value: this.selected });
    },

    clear() {
        if (this.disabled) return;
        this.selected = this.multiple ? [] : '';
        this.$dispatch('aui-select-change', { value: this.selected });
    },

    highlightNext() {
        if (!this.open) {
            this.openMenu();
            return;
        }
        const total = this.filteredOptions.length;
        if (total === 0) return;
        this.highlightedIndex = (this.highlightedIndex + 1) % total;
    },

    highlightPrev() {
        if (!this.open) {
            this.openMenu();
            return;
        }
        const total = this.filteredOptions.length;
        if (total === 0) return;
        this.highlightedIndex = (this.highlightedIndex - 1 + total) % total;
    },

    selectHighlighted() {
        const list = this.filteredOptions;
        if (!this.open || list.length === 0) return;
        const option = list[this.highlightedIndex] ?? list[0];
        if (option) this.choose(option);
    },
}));

// Enregistre dataGrid, Alpine.store('context'), PkgGapp Studio et permissionsMatrix sans jQuery
registerAlpineCrud(Alpine);
registerVsDirectives(Alpine);
Alpine.data('permissionsMatrix', permissionsMatrix);
Alpine.data('iaPromptWorkspace', iaPromptWorkspace);

Alpine.data('auiTopbarNotifications', (config = {}) => ({
    open: false,
    loading: false,
    savingSound: false,
    markingAll: false,
    audioBlocked: false,
    userId: Number(config.userId || 0),
    feedUrl: config.feedUrl || '',
    markAsReadUrlTemplate: config.markAsReadUrlTemplate || '',
    markAllUrl: config.markAllUrl || '',
    soundPreferenceUrl: config.soundPreferenceUrl || '',
    notificationIconUrl: config.notificationIconUrl || '/images/logo.png',
    pollIntervalMs: Number(config.pollIntervalMs || 20000),
    backgroundPollIntervalMs: Number(config.backgroundPollIntervalMs || 30000),
    feedVersion: String(config.initialFeedVersion || ''),
    notifications: Array.isArray(config.initialItems) ? config.initialItems : [],
    unreadCount: Number(config.initialUnreadCount || 0),
    latestUnreadId: Number(config.initialLatestUnreadId || 0),
    soundState: config.initialSoundState || {
        user_mode: 'all',
        effective_mode: 'all',
        sound_volume: 100,
        user_muted: false,
        muted_by_trainer: false,
        effective_muted: false,
        trainer_name: null,
        groupe_label: null,
        muted_at_human: null,
    },
    soundVolume: 100,
    desktopNotifSupported: false,
    desktopPermission: 'unsupported',
    desktopNotifEnabled: false,
    desktopPromptDismissed: false,
    lastSeenId: 0,
    lastActiveMode: 'all',
    _tabId: `tab-${Math.random().toString(36).slice(2)}-${Date.now()}`,
    _pollTimer: null,
    _pollWorker: null,
    _pollWorkerUrl: null,
    _broadcastChannel: null,
    _inFlight: false,
    _stopped: false,
    _errorCount: 0,
    _lastPollAt: 0,
    _onVisibility: null,
    _onRefreshEvent: null,
    _onBeforeUnload: null,
    _unsubscribeSound: null,

    get lastSeenStorageKey() {
        return `aui-notif-last-seen-${this.userId}`;
    },

    get lastActiveModeStorageKey() {
        return `aui-notif-last-active-mode-${this.userId}`;
    },

    get leaderStorageKey() {
        return `aui-notif-leader-${this.userId}`;
    },

    get desktopEnabledStorageKey() {
        return `aui-notif-desktop-enabled-${this.userId}`;
    },

    get desktopPromptDismissedKey() {
        return `aui-notif-desktop-prompt-dismissed-${this.userId}`;
    },

    get broadcastChannelName() {
        return `aui-notifications-${this.userId}`;
    },

    get showDesktopPrompt() {
        return this.desktopNotifSupported
            && this.desktopPermission === 'default'
            && !this.desktopPromptDismissed
            && !this.open;
    },

    get csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    },

    init() {
        this.soundVolume = NotificationSound.normalizeVolume(
            this.soundState?.sound_volume ?? 100
        );
        NotificationSound.setVolume(this.soundVolume);
        NotificationSound.setupAutoUnlock();

        this._unsubscribeSound = NotificationSound.onStatusChange(({ blocked }) => {
            this.audioBlocked = Boolean(blocked);
        });

        this.initDesktopNotificationState();
        this.initCrossTabChannel();
        this.initPollWorker();

        const storedMax = this.readStoredLastSeenId();
        const initialLatest = Number(config.initialLatestUnreadId || 0);
        const initialMax = Math.max(initialLatest, storedMax);

        if (storedMax > 0 && initialLatest > storedMax && !this.soundState?.effective_muted) {
            const newSinceLastVisit = this.notifications.filter(
                (item) => !item.is_read && Number(item.id) > storedMax
            );
            if (newSinceLastVisit.length > 0) {
                this.notifyNewItems(newSinceLastVisit);
            }
        }

        this.lastSeenId = initialMax;
        this.writeStoredLastSeenId(initialMax);

        const storedMode = this.readStoredLastActiveMode();
        if (storedMode === 'all' || storedMode === 'priority_only') {
            this.lastActiveMode = storedMode;
        } else if (this.soundState?.user_mode === 'priority_only') {
            this.lastActiveMode = 'priority_only';
        }

        this._onVisibility = () => {
            if (!document.hidden && !this._stopped) {
                if ((Date.now() - this._lastPollAt) >= 5000 && this.claimOrCheckLeader()) {
                    this.fetchFeed({ playSoundOnNew: true });
                } else {
                    this.schedulePoll();
                }
            }
        };
        this._onRefreshEvent = () => this.fetchFeed({ playSoundOnNew: false, ignoreVersion: true });
        this._onBeforeUnload = () => this.releaseLeaderLease();

        document.addEventListener('visibilitychange', this._onVisibility);
        window.addEventListener('gapp-notifications-refresh', this._onRefreshEvent);
        window.addEventListener('beforeunload', this._onBeforeUnload);

        this.claimOrCheckLeader();
        this.schedulePoll();
    },

    destroy() {
        this._stopped = true;
        this.clearScheduledPoll();
        if (this._pollWorker) {
            try {
                this._pollWorker.terminate();
            } catch (_) {
                // Ignorer
            }
            this._pollWorker = null;
        }
        if (this._pollWorkerUrl && typeof URL !== 'undefined') {
            try {
                URL.revokeObjectURL(this._pollWorkerUrl);
            } catch (_) {
                // Ignorer
            }
            this._pollWorkerUrl = null;
        }
        if (this._broadcastChannel) {
            try {
                this._broadcastChannel.close();
            } catch (_) {
                // Ignorer
            }
            this._broadcastChannel = null;
        }
        this.releaseLeaderLease();
        if (this._onVisibility) {
            document.removeEventListener('visibilitychange', this._onVisibility);
        }
        if (this._onRefreshEvent) {
            window.removeEventListener('gapp-notifications-refresh', this._onRefreshEvent);
        }
        if (this._onBeforeUnload) {
            window.removeEventListener('beforeunload', this._onBeforeUnload);
        }
        if (this._unsubscribeSound) {
            this._unsubscribeSound();
            this._unsubscribeSound = null;
        }
    },

    initDesktopNotificationState() {
        this.desktopNotifSupported = typeof window !== 'undefined'
            && 'Notification' in window
            && Boolean(window.isSecureContext);

        if (!this.desktopNotifSupported) {
            this.desktopPermission = 'unsupported';
            this.desktopNotifEnabled = false;
            this.desktopPromptDismissed = true;
            return;
        }

        this.desktopPermission = window.Notification.permission || 'default';
        try {
            const savedPref = window.localStorage.getItem(this.desktopEnabledStorageKey);
            this.desktopNotifEnabled = savedPref === null
                ? this.desktopPermission === 'granted'
                : savedPref === '1' && this.desktopPermission === 'granted';
            this.desktopPromptDismissed = window.sessionStorage.getItem(this.desktopPromptDismissedKey) === '1';
        } catch (_) {
            this.desktopNotifEnabled = this.desktopPermission === 'granted';
            this.desktopPromptDismissed = false;
        }
    },

    initCrossTabChannel() {
        if (typeof window === 'undefined' || typeof window.BroadcastChannel !== 'function' || !this.userId) {
            return;
        }
        try {
            this._broadcastChannel = new window.BroadcastChannel(this.broadcastChannelName);
            this._broadcastChannel.onmessage = (event) => {
                const msg = event?.data;
                if (!msg || msg.sender === this._tabId || Number(msg.userId) !== this.userId) {
                    return;
                }
                if (msg.type === 'feed' && msg.payload) {
                    this.applyFeedPayload(msg.payload, { playSoundOnNew: false });
                } else if (msg.type === 'sound-state' && msg.soundState) {
                    this.applySoundState(msg.soundState);
                }
            };
        } catch (_) {
            this._broadcastChannel = null;
        }
    },

    broadcastMessage(type, extra = {}) {
        if (!this._broadcastChannel) {
            return;
        }
        try {
            this._broadcastChannel.postMessage({
                type,
                userId: this.userId,
                sender: this._tabId,
                ...extra,
            });
        } catch (_) {
            // Ignorer
        }
    },

    initPollWorker() {
        if (typeof window === 'undefined' || typeof window.Worker !== 'function' || typeof Blob === 'undefined') {
            return;
        }
        try {
            const source = [
                'let t = null;',
                'self.onmessage = function(e) {',
                '  const d = e.data || {};',
                '  if (d.type === "schedule") {',
                '    if (t !== null) clearTimeout(t);',
                '    t = setTimeout(function() { t = null; self.postMessage({ type: "tick" }); }, Math.max(4000, Number(d.delayMs) || 20000));',
                '  } else if (d.type === "cancel") {',
                '    if (t !== null) { clearTimeout(t); t = null; }',
                '  }',
                '};',
            ].join('\n');
            const blob = new Blob([source], { type: 'application/javascript' });
            this._pollWorkerUrl = URL.createObjectURL(blob);
            this._pollWorker = new window.Worker(this._pollWorkerUrl);
            this._pollWorker.onmessage = (e) => {
                if (e?.data?.type === 'tick') {
                    this.onPollTick();
                }
            };
            this._pollWorker.onerror = () => {
                try {
                    this._pollWorker?.terminate();
                } catch (_) {
                    // Ignorer
                }
                this._pollWorker = null;
            };
        } catch (_) {
            this._pollWorker = null;
        }
    },

    claimOrCheckLeader() {
        if (!this.userId) {
            return true;
        }
        const now = Date.now();
        const leaseMs = Math.max(45000, Math.round(Math.max(this.pollIntervalMs, this.backgroundPollIntervalMs) * 1.6));
        try {
            const raw = window.localStorage.getItem(this.leaderStorageKey);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && parsed.tabId && parsed.tabId !== this._tabId && Number(parsed.expiresAt) > now) {
                    return false;
                }
            }
            window.localStorage.setItem(this.leaderStorageKey, JSON.stringify({
                tabId: this._tabId,
                expiresAt: now + leaseMs,
            }));
            return true;
        } catch (_) {
            return true;
        }
    },

    releaseLeaderLease() {
        if (!this.userId) {
            return;
        }
        try {
            const raw = window.localStorage.getItem(this.leaderStorageKey);
            if (!raw) {
                return;
            }
            const parsed = JSON.parse(raw);
            if (parsed?.tabId === this._tabId) {
                window.localStorage.removeItem(this.leaderStorageKey);
            }
        } catch (_) {
            // Ignorer
        }
    },

    readStoredLastSeenId() {
        try {
            return Number(window.localStorage.getItem(this.lastSeenStorageKey) || 0);
        } catch (_) {
            return 0;
        }
    },

    writeStoredLastSeenId(id) {
        try {
            const current = this.readStoredLastSeenId();
            if (id > current) {
                window.localStorage.setItem(this.lastSeenStorageKey, String(id));
            }
        } catch (_) {
            // Ignorer
        }
    },

    readStoredLastActiveMode() {
        try {
            return window.localStorage.getItem(this.lastActiveModeStorageKey) || '';
        } catch (_) {
            return '';
        }
    },

    writeStoredLastActiveMode(mode) {
        try {
            if (mode === 'all' || mode === 'priority_only') {
                window.localStorage.setItem(this.lastActiveModeStorageKey, mode);
            }
        } catch (_) {
            // Ignorer
        }
    },

    clearScheduledPoll() {
        if (this._pollTimer !== null) {
            window.clearTimeout(this._pollTimer);
            this._pollTimer = null;
        }
        if (this._pollWorker) {
            try {
                this._pollWorker.postMessage({ type: 'cancel' });
            } catch (_) {
                // Ignorer
            }
        }
    },

    schedulePoll(overrideDelayMs = null) {
        this.clearScheduledPoll();
        if (this._stopped || !this.feedUrl || !(this.pollIntervalMs > 0)) {
            return;
        }

        const baseDelay = overrideDelayMs !== null
            ? Number(overrideDelayMs)
            : (document.hidden ? this.backgroundPollIntervalMs : this.pollIntervalMs);
        const jitterFactor = overrideDelayMs !== null ? 1 : (0.8 + Math.random() * 0.4);
        const delayMs = Math.max(4000, Math.round(baseDelay * jitterFactor));

        if (this._pollWorker) {
            try {
                this._pollWorker.postMessage({ type: 'schedule', delayMs });
                return;
            } catch (_) {
                // Bascule sur setTimeout classique
            }
        }

        this._pollTimer = window.setTimeout(() => {
            this._pollTimer = null;
            this.onPollTick();
        }, delayMs);
    },

    onPollTick() {
        if (this._stopped) {
            return;
        }
        if (!this.claimOrCheckLeader()) {
            this.schedulePoll();
            return;
        }
        this.fetchFeed({ playSoundOnNew: true });
    },

    toggleOpen() {
        this.open = !this.open;
        if (this.open) {
            this.fetchFeed({ playSoundOnNew: false, ignoreVersion: true });
        }
    },

    applySoundState(soundState) {
        if (!soundState || typeof soundState !== 'object') {
            return;
        }
        this.soundState = soundState;
        if (soundState.sound_volume !== undefined) {
            this.soundVolume = NotificationSound.normalizeVolume(soundState.sound_volume);
            NotificationSound.setVolume(this.soundVolume);
        }
        if (this.soundState.effective_muted) {
            NotificationSound.clearPending();
        }
    },

    applyFeedPayload(data, { playSoundOnNew = false } = {}) {
        const previousMax = Math.max(this.lastSeenId, this.readStoredLastSeenId());

        if (data.v) {
            this.feedVersion = String(data.v);
        }
        this.notifications = Array.isArray(data.items) ? data.items : [];
        this.unreadCount = Number(data.unread_count || 0);
        this.latestUnreadId = Number(data.latest_unread_id || 0);
        if (data.sound_state && typeof data.sound_state === 'object') {
            this.applySoundState(data.sound_state);
        }

        const newUnread = this.notifications.filter(
            (item) => !item.is_read && Number(item.id) > previousMax
        );

        const nextSeen = Math.max(previousMax, this.latestUnreadId);
        this.lastSeenId = nextSeen;
        this.writeStoredLastSeenId(nextSeen);

        if (playSoundOnNew && newUnread.length > 0) {
            this.notifyNewItems(newUnread);
        }
    },

    async fetchFeed({ playSoundOnNew = false, ignoreVersion = false } = {}) {
        if (!this.feedUrl || this._inFlight || this._stopped) {
            return;
        }

        this._inFlight = true;
        this._lastPollAt = Date.now();
        if (this.open && this.notifications.length === 0) {
            this.loading = true;
        }

        try {
            const separator = this.feedUrl.includes('?') ? '&' : '?';
            const versionParam = (!ignoreVersion && this.feedVersion)
                ? `&v=${encodeURIComponent(this.feedVersion)}`
                : '';
            const res = await fetch(`${this.feedUrl}${separator}json=1${versionParam}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (res.status === 401 || res.status === 419) {
                this.destroy();
                return;
            }

            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }

            const data = await res.json();
            if (data && data.changed === false) {
                if (data.v) {
                    this.feedVersion = String(data.v);
                }
                this._errorCount = 0;
                this.schedulePoll();
                return;
            }

            this.applyFeedPayload(data, { playSoundOnNew });
            this.broadcastMessage('feed', { payload: data });

            this._errorCount = 0;
            this.schedulePoll();
        } catch (_) {
            this._errorCount += 1;
            const base = document.hidden ? this.backgroundPollIntervalMs : this.pollIntervalMs;
            const backoff = Math.min(90000, base * Math.pow(2, this._errorCount));
            this.schedulePoll(backoff);
        } finally {
            this._inFlight = false;
            this.loading = false;
        }
    },

    async notifyNewItems(newUnreadItems) {
        const soundPlayed = await this.playSoundForBatch(newUnreadItems);
        this.showDesktopNotifications(newUnreadItems, soundPlayed);
    },

    async playSoundForBatch(newUnreadItems) {
        const effectiveMode = this.soundState?.effective_mode || 'all';
        if (effectiveMode === 'muted' || this.soundVolume <= 0) {
            NotificationSound.clearPending();
            return false;
        }

        const hasPriority = newUnreadItems.some((item) => Boolean(item.is_priority || item.is_sound_alert));
        if (effectiveMode === 'priority_only' && !hasPriority) {
            return false;
        }

        return NotificationSound.play(hasPriority ? 'alert' : 'normal', { queueIfBlocked: true });
    },

    showDesktopNotifications(newUnreadItems, soundPlayed = false) {
        if (!this.desktopNotifSupported || this.desktopPermission !== 'granted' || !this.desktopNotifEnabled) {
            return;
        }
        const isBrowserInactive = document.hidden || (typeof document.hasFocus === 'function' && !document.hasFocus());
        if (!isBrowserInactive || !Array.isArray(newUnreadItems) || newUnreadItems.length === 0) {
            return;
        }

        const latest = newUnreadItems[0];
        const count = newUnreadItems.length;
        const title = count > 1
            ? `${latest.title || 'Soli LMS'} (+${count - 1})`
            : (latest.title || 'Nouvelle notification Soli LMS');
        const body = latest.message_excerpt || latest.type_label || 'Cliquez pour consulter dans Soli LMS.';

        try {
            const notif = new window.Notification(title, {
                body,
                icon: this.notificationIconUrl,
                tag: `soli-lms-notif-${latest.id}`,
                silent: Boolean(soundPlayed || this.soundState?.effective_muted || this.soundVolume <= 0),
            });
            notif.onclick = () => {
                try {
                    window.focus();
                } catch (_) {
                    // Ignorer
                }
                notif.close();
                if (latest.data_lien) {
                    this.markAsRead(latest, true);
                } else {
                    this.open = true;
                }
            };
        } catch (_) {
            // Ignorer si Notification OS indisponible dans ce contexte
        }
    },

    async requestDesktopNotifications() {
        await NotificationSound.unlockFromUserGesture(null);
        if (!this.desktopNotifSupported) {
            return;
        }

        try {
            const permission = await window.Notification.requestPermission();
            this.desktopPermission = permission;
            if (permission === 'granted') {
                this.desktopNotifEnabled = true;
                window.localStorage.setItem(this.desktopEnabledStorageKey, '1');
                this.dismissDesktopPrompt();
                Alpine.store('activeUi')?.notify({
                    type: 'success',
                    message: 'Alertes bureau et son activés pour VS Code et les onglets en arrière-plan.',
                });
            } else if (permission === 'denied') {
                this.desktopNotifEnabled = false;
                window.localStorage.setItem(this.desktopEnabledStorageKey, '0');
                this.dismissDesktopPrompt();
                Alpine.store('activeUi')?.notify({
                    type: 'warning',
                    message: 'Alertes bureau refusées dans le navigateur. Le son reste actif.',
                });
            }
        } catch (_) {
            // Ignorer
        }
    },

    toggleDesktopNotifications() {
        if (!this.desktopNotifSupported) {
            return;
        }
        if (this.desktopPermission !== 'granted') {
            this.requestDesktopNotifications();
            return;
        }
        this.desktopNotifEnabled = !this.desktopNotifEnabled;
        try {
            window.localStorage.setItem(this.desktopEnabledStorageKey, this.desktopNotifEnabled ? '1' : '0');
        } catch (_) {
            // Ignorer
        }
    },

    dismissDesktopPrompt() {
        this.desktopPromptDismissed = true;
        try {
            window.sessionStorage.setItem(this.desktopPromptDismissedKey, '1');
        } catch (_) {
            // Ignorer
        }
    },

    onVolumeInput() {
        this.soundVolume = NotificationSound.setVolume(this.soundVolume);
    },

    async saveVolume() {
        await this.updateSoundPreference({ sound_volume: this.soundVolume }, { notifySuccess: false });
    },

    async updateSoundPreference(payload, { notifySuccess = true } = {}) {
        if (!this.soundPreferenceUrl || this.savingSound || this.soundState?.muted_by_trainer) {
            return;
        }

        this.savingSound = true;
        try {
            const res = await fetch(this.soundPreferenceUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });

            const data = await res.json().catch(() => ({}));
            if (data.sound_state) {
                this.applySoundState(data.sound_state);
                this.broadcastMessage('sound-state', { soundState: data.sound_state });
            }
            if (!res.ok) {
                Alpine.store('activeUi')?.notify({
                    type: 'warning',
                    message: data.message || 'Impossible de modifier la préférence sonore.',
                });
                return;
            }

            if (payload.sound_mode === 'all' || payload.sound_mode === 'priority_only') {
                this.lastActiveMode = payload.sound_mode;
                this.writeStoredLastActiveMode(payload.sound_mode);
            }

            if (notifySuccess) {
                Alpine.store('activeUi')?.notify({
                    type: 'success',
                    message: data.message || 'Préférence sonore mise à jour.',
                });
            }
        } catch (_) {
            Alpine.store('activeUi')?.notify({
                type: 'danger',
                message: 'Erreur réseau lors de la mise à jour sonore.',
            });
        } finally {
            this.savingSound = false;
        }
    },

    async setSoundMode(mode) {
        await this.updateSoundPreference({ sound_mode: mode }, { notifySuccess: true });
    },

    quickToggleMute() {
        if (this.soundState?.muted_by_trainer) {
            this.open = true;
            return;
        }

        const currentMode = this.soundState?.user_mode || 'all';
        if (currentMode === 'muted') {
            this.setSoundMode(this.lastActiveMode || 'all');
            return;
        }

        this.lastActiveMode = currentMode;
        this.writeStoredLastActiveMode(currentMode);
        this.setSoundMode('muted');
    },

    async testSound() {
        if (this.soundState?.effective_muted) {
            return;
        }
        NotificationSound.setVolume(this.soundVolume);
        const variant = this.soundState?.effective_mode === 'priority_only' ? 'alert' : 'normal';
        const played = await NotificationSound.play(variant, { queueIfBlocked: false });
        if (!played) {
            Alpine.store('activeUi')?.notify({
                type: 'info',
                message: 'Cliquez dans la page pour autoriser la lecture audio du navigateur.',
            });
        }
    },

    async unlockAudio() {
        if (this.soundState?.effective_muted) {
            NotificationSound.clearPending();
            return;
        }
        const variant = this.soundState?.effective_mode === 'priority_only' ? 'alert' : 'normal';
        await NotificationSound.unlockFromUserGesture(variant);
    },

    async markAsRead(item, navigateAfter = false) {
        if (!item) return;

        if (!item.is_read && this.markAsReadUrlTemplate) {
            const url = this.markAsReadUrlTemplate.replace(':id', String(item.id));
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    item.is_read = true;
                    if (data.unread_count !== undefined) {
                        this.unreadCount = Number(data.unread_count);
                    } else {
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                    }
                }
            } catch (_) {
                // Ne pas bloquer la navigation
            }
        }

        if (navigateAfter && item.data_lien) {
            this.open = false;
            window.location.href = item.data_lien;
        }
    },

    async markAllAsRead() {
        if (!this.markAllUrl || this.markingAll || this.unreadCount <= 0) {
            return;
        }

        this.markingAll = true;
        try {
            const res = await fetch(this.markAllUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            if (res.ok) {
                this.notifications = this.notifications.map((n) => ({ ...n, is_read: true }));
                this.unreadCount = 0;
                Alpine.store('activeUi')?.notify({
                    type: 'success',
                    message: 'Toutes les notifications ont été marquées comme lues.',
                });
            }
        } finally {
            this.markingAll = false;
        }
    },
}));

function bootActiveUi() {
    Alpine.start();
    document.documentElement.removeAttribute('data-aui-booting');
    window.GappUI?.RichTextAdapter?.initStandalone?.(document);

    const store = Alpine.store('activeUi');
    if (Array.isArray(window.notifications)) {
        window.notifications.forEach((notification) => {
            if (!notification?.message) return;
            const normalizedType = notification.type === 'error' ? 'danger' : (notification.type || 'info');
            store.notify({
                type: normalizedType,
                title: notification.title || (normalizedType === 'danger' ? 'Erreur' : ''),
                message: notification.message,
                details: notification.details || '',
                duration: notification.duration !== undefined
                    ? notification.duration
                    : (normalizedType === 'danger' ? DEFAULT_DANGER_TOAST_DURATION_MS : DEFAULT_TOAST_DURATION_MS),
            });
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootActiveUi);
} else {
    bootActiveUi();
}
