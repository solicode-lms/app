@extends('layouts.admin-tw')

@section('title', __('Console de Pilotage'))
@section('hide_topbar_title', '1')

@section('content')
@php
    $consoleConfig = [
        'initialSnapshot' => $snapshot,
        'filterOptions' => $filterOptions,
        'initialFilters' => $initialFilters,
        'isFilterPinned' => (bool) ($isFilterPinned ?? false),
        'initialUiPrefs' => $initialUiPrefs ?? [
            'urgences_only' => false,
            'right_panel_hidden' => false,
            'activite_view' => 'classe',
            'activite_group_by' => 'tutoriel',
        ],
        'urls' => [
            'data' => route('consolePilotage.data'),
            'checkUpdates' => route('consolePilotage.checkUpdates'),
            'refreshStats' => route('consolePilotage.refreshStats'),
            'savePreferences' => route('consolePilotage.savePreferences'),
            'pinFilter' => \Illuminate\Support\Facades\Route::has('userModelFilters.pin')
                ? route('userModelFilters.pin')
                : null,
            'unpinFilter' => \Illuminate\Support\Facades\Route::has('userModelFilters.unpin')
                ? route('userModelFilters.unpin')
                : null,
            'filterOptions' => \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.filterContextOptions')
                ? route('widgetUtilisateurs.filterContextOptions')
                : null,
        ],
    ];
@endphp

@once
<style>
.aui-console-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    height: 2.75rem;
    padding: 0 0.85rem;
    border-bottom: 2px solid transparent;
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--aui-text-secondary);
    white-space: nowrap;
    transition: color 140ms ease, border-color 140ms ease, background-color 140ms ease;
}
.aui-console-tab:hover {
    color: var(--aui-text);
    background-color: var(--aui-surface-hover);
}
.aui-console-tab.is-active {
    color: var(--aui-brand);
    border-bottom-color: var(--aui-brand);
    font-weight: 600;
}
.aui-seat {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding: 0.65rem 0.75rem;
    border-radius: var(--aui-radius-lg);
    border: 1px solid var(--aui-border);
    background-color: var(--aui-surface);
    transition: border-color 140ms ease, box-shadow 140ms ease, transform 140ms ease;
}
.aui-seat:hover {
    border-color: var(--aui-border-strong);
    box-shadow: var(--aui-shadow-sm);
    transform: translateY(-1px);
}
.aui-seat--raised {
    border-color: var(--aui-status-danger-border);
    background: linear-gradient(180deg, var(--aui-status-danger-soft) 0%, var(--aui-surface) 48%);
}
.aui-seat--presenter {
    border-color: var(--aui-brand-soft-border);
    background: linear-gradient(180deg, var(--aui-brand-soft) 0%, var(--aui-surface) 48%);
}
.aui-seat--warning {
    border-color: var(--aui-status-amber-border);
    background: linear-gradient(180deg, var(--aui-status-amber-soft) 0%, var(--aui-surface) 44%);
}
.aui-seat--absent {
    border-style: dashed;
    border-color: var(--aui-border-strong);
    background-color: var(--aui-surface-subtle);
    opacity: 0.68;
}
.aui-seat--absent:hover {
    opacity: 0.92;
}
.aui-seat-avatar-wrap {
    position: relative;
    width: 2.5rem;
    height: 2.5rem;
    flex-shrink: 0;
}
.aui-seat-avatar {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 9999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 700;
    border: 2px solid var(--aui-border);
    background-color: var(--aui-surface-subtle);
    color: var(--aui-text);
}
.aui-seat-avatar--danger {
    border-color: var(--aui-status-danger);
    background-color: var(--aui-status-danger-soft);
    color: var(--aui-status-danger-text);
}
.aui-seat-avatar--brand {
    border-color: var(--aui-brand);
    background-color: var(--aui-brand-soft);
    color: var(--aui-brand-soft-text);
}
.aui-seat-avatar--amber {
    border-color: var(--aui-status-amber);
    background-color: var(--aui-status-amber-soft);
    color: var(--aui-status-amber-text);
}
.aui-seat-avatar--success {
    border-color: var(--aui-status-success-border);
    background-color: var(--aui-status-success-soft);
    color: var(--aui-status-success-text);
}
.aui-seat-avatar--absent {
    border-style: dashed;
    border-color: var(--aui-border-strong);
    color: var(--aui-text-muted);
}
.aui-avatar-activity-dot {
    position: absolute;
    right: -2px;
    bottom: -2px;
    width: 1.15rem;
    height: 1.15rem;
    border-radius: 9999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.56rem;
    border: 2px solid var(--aui-surface);
    color: #ffffff;
}
.aui-avatar-hand-badge {
    position: absolute;
    right: -5px;
    top: -5px;
    width: 1.35rem;
    height: 1.35rem;
    border-radius: 9999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.62rem;
    background-color: var(--aui-status-danger);
    color: #ffffff;
    border: 2px solid var(--aui-surface);
    box-shadow: var(--aui-shadow-xs);
    animation: aui-hand-pulse 1.9s ease-in-out infinite;
}
@keyframes aui-hand-pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.12); }
}
</style>

<script>
window.consolePilotageApp = function (cfg) {
    return {
        snapshot: cfg.initialSnapshot || {},
        filterOptions: cfg.filterOptions || {},
        filters: Object.assign({ filiere_id: '', groupe_id: '', projet_id: '' }, cfg.initialFilters || {}),
        isFilterPinned: Boolean(cfg.isFilterPinned),
        autoPinFilters: true,
        urls: cfg.urls || {},
        activeTab: 'activite',
        activiteView: cfg.initialUiPrefs?.activite_view === 'table' ? 'table' : 'classe',
        activiteGroupBy: ['tutoriel', 'parcours', 'situation', 'groupe', 'none'].includes(cfg.initialUiPrefs?.activite_group_by)
            ? cfg.initialUiPrefs.activite_group_by
            : 'tutoriel',
        activiteFilter: 'all',
        valFilter: 'all',
        urgencyOnly: Boolean(cfg.initialUiPrefs?.urgences_only),
        rightPanelUserHidden: Boolean(cfg.initialUiPrefs?.right_panel_hidden),
        rightPanelForceOpen: false,
        search: '',
        openDropdownId: null,
        loading: false,
        isStale: false,
        liveSyncEnabled: true,
        livePollIntervalMs: 3000,
        _liveTimer: null,
        _liveInFlight: false,
        _liveErrorCount: 0,
        _liveTickCount: 0,
        drawerTask: null,
        activePresenceSeance: null,
        crudModalFullUrls: {
            realisationTache: '',
            suiviAccompagnement: '',
            presence: '',
        },

        init() {
            this._onVisibilityOrFocus = () => {
                if (!document.hidden && this.liveSyncEnabled) {
                    this.pollLive();
                }
            };
            document.addEventListener('visibilitychange', this._onVisibilityOrFocus);
            window.addEventListener('focus', this._onVisibilityOrFocus);
            this.scheduleLivePoll(this.livePollIntervalMs);
        },

        destroy() {
            if (this._liveTimer) {
                window.clearTimeout(this._liveTimer);
                this._liveTimer = null;
            }
            if (this._onVisibilityOrFocus) {
                document.removeEventListener('visibilitychange', this._onVisibilityOrFocus);
                window.removeEventListener('focus', this._onVisibilityOrFocus);
            }
        },

        shouldPauseLivePoll() {
            if (!this.liveSyncEnabled || document.hidden || this.loading || this._liveInFlight) {
                return true;
            }
            if (this.openDropdownId !== null) {
                return true;
            }
            const active = document.activeElement;
            if (active && active.closest && active.closest('#console-pilotage-root') && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName)) {
                return true;
            }
            return false;
        },

        scheduleLivePoll(delayMs) {
            if (this._liveTimer) {
                window.clearTimeout(this._liveTimer);
                this._liveTimer = null;
            }
            if (!this.liveSyncEnabled) return;
            this._liveTimer = window.setTimeout(() => {
                this._liveTimer = null;
                this.pollLive();
            }, Math.max(1000, delayMs || this.livePollIntervalMs));
        },

        toggleLiveSync() {
            this.liveSyncEnabled = !this.liveSyncEnabled;
            if (this.liveSyncEnabled) {
                this._liveErrorCount = 0;
                this.pollLive();
            } else if (this._liveTimer) {
                window.clearTimeout(this._liveTimer);
                this._liveTimer = null;
            }
        },

        async pollLive() {
            if (!this.urls.data || !window.GappUI?.HttpClient) return;
            if (this.shouldPauseLivePoll()) {
                this.scheduleLivePoll(this.livePollIntervalMs);
                return;
            }

            this._liveInFlight = true;
            this._liveTickCount += 1;
            let nextDelay = this.livePollIntervalMs;

            try {
                const forceTimeTick = (this._liveTickCount % 20) === 0;
                const params = forceTimeTick
                    ? { ...this.filters }
                    : { ...this.filters, _known_version: this.snapshot.version || '' };

                const res = await window.GappUI.HttpClient.get(this.urls.data, params);
                if (res && !res.unchanged) {
                    this.snapshot = res;
                    this.isStale = false;
                }
                this._liveErrorCount = 0;
            } catch (err) {
                const status = Number(err?.status || 0);
                if (status === 401 || status === 419) {
                    this.liveSyncEnabled = false;
                    return;
                }
                this._liveErrorCount += 1;
                nextDelay = Math.min(30000, this.livePollIntervalMs * Math.pow(2, this._liveErrorCount));
            } finally {
                this._liveInFlight = false;
                if (this.liveSyncEnabled) {
                    this.scheduleLivePoll(nextDelay);
                }
            }
        },

        hasActiveContextFilters() {
            return Boolean(this.filters.filiere_id || this.filters.groupe_id || this.filters.projet_id);
        },

        persistedContextPayload() {
            const payload = {};
            ['filiere_id', 'groupe_id', 'projet_id'].forEach((key) => {
                const val = String(this.filters[key] || '').trim();
                if (val !== '') payload[key] = val;
            });
            return payload;
        },

        matchesSearch(values) {
            const q = (this.search || '').trim().toLowerCase();
            if (!q) return true;
            return values.some((v) => String(v || '').toLowerCase().includes(q));
        },

        isActiviteUrgent(row) {
            return Boolean(row?.has_raised_hand || row?.is_urgent || row?.statut_code === 'MULTIPLE' || row?.statut_code === 'SANS_TACHE_30');
        },

        filteredActivite(ignoreSubFilter = false) {
            return (this.snapshot.activite || []).filter((r) => {
                if (this.urgencyOnly && !this.isActiviteUrgent(r)) return false;
                if (!ignoreSubFilter) {
                    if (this.activiteFilter === 'aide' && !r.has_raised_hand) return false;
                    if (this.activiteFilter === 'hors_cadre' && !this.isActiviteUrgent(r)) return false;
                    if (['N1', 'N2', 'N3'].includes(this.activiteFilter) && (r.parcours_code !== this.activiteFilter || r.statut_code === 'ABSENT')) return false;
                    if (this.activiteFilter === 'ABSENT' && r.statut_code !== 'ABSENT') return false;
                }
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.parcours_code, r.statut_code, r.aide_source, r.groupe_nom]);
            });
        },

        activiteFilterCounts() {
            const base = this.filteredActivite(true);
            return {
                all: base.length,
                aide: base.filter((r) => r.has_raised_hand).length,
                hors_cadre: base.filter((r) => this.isActiviteUrgent(r)).length,
                N1: base.filter((r) => r.parcours_code === 'N1' && r.statut_code !== 'ABSENT').length,
                N2: base.filter((r) => r.parcours_code === 'N2' && r.statut_code !== 'ABSENT').length,
                N3: base.filter((r) => r.parcours_code === 'N3' && r.statut_code !== 'ABSENT').length,
                ABSENT: base.filter((r) => r.statut_code === 'ABSENT').length,
            };
        },

        groupedActivite() {
            const rows = this.filteredActivite();
            if (rows.length === 0) return [];

            const presentsTotal = rows.filter((r) => r.statut_code !== 'ABSENT').length;
            const makeGroup = (meta, list) => {
                const isAbsent = Boolean(meta.isAbsentGroup);
                const raisedCount = list.filter((r) => r.has_raised_hand).length;
                const pct = !isAbsent && presentsTotal > 0 ? Math.round((list.length / presentsTotal) * 100) : null;
                return {
                    key: meta.key,
                    label: meta.label,
                    badge: meta.badge || '',
                    badgeClass: meta.badgeClass || 'aui-badge-neutral',
                    isAbsentGroup: isAbsent,
                    tutoUrl: meta.tutoUrl || null,
                    classScope: meta.classScope || null,
                    classFullUrl: meta.classFullUrl || null,
                    count: list.length,
                    pct,
                    raisedCount,
                    rows: list,
                };
            };

            const mode = this.activiteGroupBy || 'tutoriel';
            const absents = rows.filter((r) => r.statut_code === 'ABSENT');
            const presents = rows.filter((r) => r.statut_code !== 'ABSENT');
            const groups = [];

            if (mode === 'none') {
                if (presents.length > 0) {
                    groups.push(makeGroup({
                        key: 'none-active',
                        label: 'Postes actifs en salle',
                        badge: 'Salle',
                        badgeClass: 'aui-badge-info',
                    }, presents));
                }
                if (absents.length > 0) {
                    groups.push(makeGroup({
                        key: 'none-absent',
                        label: 'Places vides · Absents du jour',
                        badge: 'Absents',
                        badgeClass: 'aui-badge-neutral',
                        isAbsentGroup: true,
                    }, absents));
                }
                return groups;
            }

            if (mode === 'tutoriel') {
                const horsCadre = presents.filter((r) => r.statut_code === 'MULTIPLE' || r.statut_code === 'SANS_TACHE_30');
                const transition = presents.filter((r) => r.statut_code === 'TRANSITION');
                const withTask = presents.filter((r) => !['MULTIPLE', 'SANS_TACHE_30', 'TRANSITION'].includes(r.statut_code));

                if (horsCadre.length > 0) {
                    groups.push(makeGroup({
                        key: 'tuto-hors-cadre',
                        label: 'Hors cadre · Doublons & Inactifs >= 30 min',
                        badge: 'Urgent',
                        badgeClass: 'aui-badge-amber',
                    }, horsCadre));
                }

                const byTask = new Map();
                const parcoursRank = { N1: 1, N2: 2, N3: 3, AUTRE: 4, '': 5 };
                withTask.forEach((r) => {
                    const key = r.tache_id ? ('tache-' + r.tache_id) : ('titre-' + (r.tache_titre || 'sans-tache'));
                    if (!byTask.has(key)) {
                        byTask.set(key, {
                            key,
                            label: r.tache_titre || 'Activité en cours',
                            parcours: r.parcours_code || '',
                            tutoUrl: r.tuto_url || null,
                            classScope: r.actions?.groupe_tache_scope || null,
                            classFullUrl: r.actions?.groupe_tache_modal_url || null,
                            list: [],
                        });
                    }
                    byTask.get(key).list.push(r);
                });

                Array.from(byTask.values())
                    .sort((a, b) => {
                        const rA = parcoursRank[a.parcours] ?? 9;
                        const rB = parcoursRank[b.parcours] ?? 9;
                        if (rA !== rB) return rA - rB;
                        if (b.list.length !== a.list.length) return b.list.length - a.list.length;
                        return a.label.localeCompare(b.label, 'fr');
                    })
                    .forEach((bucket) => {
                        groups.push(makeGroup({
                            key: bucket.key,
                            label: bucket.label,
                            badge: bucket.parcours ? ('Parcours-' + bucket.parcours) : 'Tâche',
                            badgeClass: bucket.parcours ? this.parcoursBadgeClass(bucket.parcours) : 'aui-badge-neutral',
                            tutoUrl: bucket.tutoUrl,
                            classScope: bucket.classScope,
                            classFullUrl: bucket.classFullUrl,
                        }, bucket.list));
                    });

                if (transition.length > 0) {
                    groups.push(makeGroup({
                        key: 'tuto-transition',
                        label: 'Transition (< 30 min sans tâche active)',
                        badge: 'Transition',
                        badgeClass: 'aui-badge-info',
                    }, transition));
                }

                if (absents.length > 0) {
                    groups.push(makeGroup({
                        key: 'tuto-absent',
                        label: 'Places vides · Absents du jour',
                        badge: 'Absents',
                        badgeClass: 'aui-badge-neutral',
                        isAbsentGroup: true,
                    }, absents));
                }
                return groups;
            }

            if (mode === 'parcours') {
                const defs = [
                    { key: 'p-hc', label: 'Hors cadre · Doublons & Inactifs >= 30 min', badge: 'Hors cadre', badgeClass: 'aui-badge-amber', fn: (r) => r.statut_code === 'MULTIPLE' || r.statut_code === 'SANS_TACHE_30' },
                    { key: 'p-n1', label: 'Parcours-N1 · Imiter (Tutoriels)', badge: 'Parcours-N1', badgeClass: 'aui-parcours-badge-n1', fn: (r) => r.parcours_code === 'N1' && !['MULTIPLE', 'SANS_TACHE_30', 'TRANSITION'].includes(r.statut_code) },
                    { key: 'p-n2', label: 'Parcours-N2 · Prototype & Live Coding', badge: 'Parcours-N2', badgeClass: 'aui-parcours-badge-n2', fn: (r) => r.parcours_code === 'N2' && !['MULTIPLE', 'SANS_TACHE_30', 'TRANSITION'].includes(r.statut_code) },
                    { key: 'p-n3', label: 'Parcours-N3 · Réalisation', badge: 'Parcours-N3', badgeClass: 'aui-parcours-badge-n3', fn: (r) => r.parcours_code === 'N3' && !['MULTIPLE', 'SANS_TACHE_30', 'TRANSITION'].includes(r.statut_code) },
                    { key: 'p-tr', label: 'Transition (< 30 min sans tâche active)', badge: 'Transition', badgeClass: 'aui-badge-info', fn: (r) => r.statut_code === 'TRANSITION' },
                    { key: 'p-au', label: 'Phase non définie', badge: 'Autre', badgeClass: 'aui-badge-neutral', fn: (r) => !['N1', 'N2', 'N3'].includes(r.parcours_code) && !['MULTIPLE', 'SANS_TACHE_30', 'TRANSITION'].includes(r.statut_code) },
                ];
                defs.forEach((d) => {
                    const list = presents.filter(d.fn);
                    if (list.length > 0) groups.push(makeGroup(d, list));
                });
                if (absents.length > 0) {
                    groups.push(makeGroup({ key: 'p-abs', label: 'Places vides · Absents du jour', badge: 'Absents', badgeClass: 'aui-badge-neutral', isAbsentGroup: true }, absents));
                }
                return groups;
            }

            if (mode === 'situation') {
                const defs = [
                    { key: 's-hand', label: 'Mains levées (Besoin d\'aide)', badge: 'Prioritaire', badgeClass: 'aui-badge-danger', fn: (r) => r.has_raised_hand },
                    { key: 's-mul', label: 'Doublons (2+ tâches en cours)', badge: 'Doublon', badgeClass: 'aui-badge-danger', fn: (r) => !r.has_raised_hand && r.statut_code === 'MULTIPLE' },
                    { key: 's-idle', label: 'Sans tâche >= 30 min', badge: 'Inactif', badgeClass: 'aui-badge-amber', fn: (r) => !r.has_raised_hand && r.statut_code === 'SANS_TACHE_30' },
                    { key: 's-lc', label: 'Au tableau (Live Coding actif)', badge: 'Live Coding', badgeClass: 'aui-badge-brand', fn: (r) => !r.has_raised_hand && r.is_live_coding_presenter },
                    { key: 's-ok', label: 'En travail conforme', badge: 'En travail', badgeClass: 'aui-badge-success', fn: (r) => !r.has_raised_hand && !r.is_live_coding_presenter && r.statut_code === 'OK' },
                    { key: 's-tr', label: 'Transition (< 30 min)', badge: 'Transition', badgeClass: 'aui-badge-info', fn: (r) => !r.has_raised_hand && r.statut_code === 'TRANSITION' },
                ];
                defs.forEach((d) => {
                    const list = presents.filter(d.fn);
                    if (list.length > 0) groups.push(makeGroup(d, list));
                });
                if (absents.length > 0) {
                    groups.push(makeGroup({ key: 's-abs', label: 'Places vides · Absents du jour', badge: 'Absents', badgeClass: 'aui-badge-neutral', isAbsentGroup: true }, absents));
                }
                return groups;
            }

            if (mode === 'groupe') {
                const byGrp = new Map();
                rows.forEach((r) => {
                    const name = r.groupe_nom || 'Sans groupe';
                    const key = 'grp-' + (r.groupe_id || name);
                    if (!byGrp.has(key)) byGrp.set(key, { key, label: name, list: [] });
                    byGrp.get(key).list.push(r);
                });
                Array.from(byGrp.values())
                    .sort((a, b) => a.label.localeCompare(b.label, 'fr'))
                    .forEach((bucket) => {
                        groups.push(makeGroup({
                            key: bucket.key,
                            label: bucket.label,
                            badge: 'Groupe',
                            badgeClass: 'aui-badge-brand',
                        }, bucket.list));
                    });
                return groups;
            }

            return groups;
        },

        activeSeats() {
            return this.filteredActivite().filter((r) => r.statut_code !== 'ABSENT');
        },

        absentSeats() {
            return this.filteredActivite().filter((r) => r.statut_code === 'ABSENT');
        },

        filteredAide() {
            return (this.snapshot.aide?.rows || []).filter((r) =>
                this.matchesSearch([r.apprenant_nom, r.tache_titre, r.source])
            );
        },

        filteredEncadrement() {
            return (this.snapshot.encadrement?.rows || []).filter((r) => {
                if (this.urgencyOnly && !(r.is_urgent || r.is_presenter || r.has_raised_hand)) return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.etat_nom]);
            });
        },

        filteredValidation(ignoreSubFilter = false) {
            return (this.snapshot.validation || []).filter((r) => {
                if (this.urgencyOnly && !(r.is_urgent || r.is_over_48h || r.priorite === 1)) return false;
                if (!ignoreSubFilter) {
                    if (this.valFilter === 'p1' && r.priorite !== 1) return false;
                    if (this.valFilter === 'p2' && r.priorite !== 2) return false;
                    if (this.valFilter === 'over48' && !r.is_over_48h) return false;
                }
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.projet_titre]);
            });
        },

        filteredAbsents() {
            return (this.snapshot.absents?.rows || []).filter((r) => {
                if (this.urgencyOnly) {
                    const hasAbsents = (r.absents_labels || []).length > 0;
                    const hasUnverified = (r.non_valides_labels || []).length > 0 || Number(r.a_verifier_count || 0) > 0;
                    return !r.est_cloturee || hasAbsents || hasUnverified;
                }
                return true;
            });
        },

        // Compteurs réactifs des 4 onglets (synchronisés en temps réel avec Urgences + Recherche)
        tabCountActivite() {
            const rows = this.filteredActivite(true);
            if (this.urgencyOnly) return String(rows.length);
            const presents = rows.filter((r) => r.statut_code !== 'ABSENT').length;
            const enTravail = rows.filter((r) => r.statut_code === 'OK').length;
            return enTravail + '/' + presents;
        },

        tabBadgeClassActivite() {
            const rows = this.filteredActivite(true);
            if (this.urgencyOnly) {
                return rows.length > 0 ? 'aui-badge-amber' : 'aui-badge-neutral';
            }
            const horsCadre = rows.filter((r) => this.isActiviteUrgent(r)).length;
            return horsCadre > 0 ? 'aui-badge-amber' : 'aui-badge-neutral';
        },

        tabCountAide() {
            return this.filteredAide().length;
        },

        tabLabelEncadrement() {
            if (this.urgencyOnly) {
                return String(this.filteredEncadrement().length);
            }
            const s = this.snapshot.badges?.encadrement || {};
            if (s.lc_n1_running) return 'En cours';
            if (s.lc_n1_ready) return 'Prêt';
            if (s.tuto_ordre) return 'Tuto #' + s.tuto_ordre;
            return String((this.snapshot.encadrement?.rows || []).length);
        },

        tabCountValidation() {
            return this.filteredValidation(true).length;
        },

        tabBadgeClassValidation() {
            const rows = this.filteredValidation(true);
            if (rows.some((r) => r.is_over_48h)) return 'aui-badge-danger';
            return rows.length > 0 ? 'aui-badge-info' : 'aui-badge-neutral';
        },

        totalUrgenciesCount() {
            const actUrg = (this.snapshot.activite || []).filter((r) => this.isActiviteUrgent(r)).length;
            const valUrg = (this.snapshot.validation || []).filter((r) => r.is_urgent || r.is_over_48h || r.priorite === 1).length;
            const absUrg = (this.snapshot.absents?.rows || []).filter((r) => !r.est_cloturee).length;
            return actUrg + valUrg + absUrg;
        },

        raisedHandSummaryText() {
            const rows = this.filteredAide();
            const names = rows.slice(0, 3).map((r) => r.apprenant_nom).join(', ');
            const extra = rows.length > 3 ? (' +' + (rows.length - 3)) : '';
            return rows.length + ' main(s) levée(s) en classe : ' + names + extra;
        },

        activePresenterRow() {
            return (this.snapshot.activite || []).find((r) => r.is_live_coding_presenter) || null;
        },

        // Panneau droit dédié Assiduité du jour (auto-masqué si vide)
        hasRightPanelData() {
            return this.filteredAbsents().length > 0;
        },

        rightPanelCount() {
            return this.filteredAbsents().reduce((sum, r) => sum + (r.absents_labels || []).length, 0);
        },

        isRightPanelVisible() {
            if (!this.hasRightPanelData()) {
                return this.rightPanelForceOpen;
            }
            return !this.rightPanelUserHidden;
        },

        // Styles ActiveUI expressifs (Indigo + Sombre monochrome)
        toneBadgeClass(tone) {
            return {
                danger: 'aui-badge-danger',
                amber: 'aui-badge-amber',
                brand: 'aui-badge-brand',
                info: 'aui-badge-info',
                success: 'aui-badge-success',
            }[tone] || 'aui-badge-neutral';
        },

        parcoursBadgeClass(code) {
            return {
                N1: 'aui-parcours-badge-n1',
                N2: 'aui-parcours-badge-n2',
                N3: 'aui-parcours-badge-n3',
            }[code] || 'aui-badge aui-badge-neutral';
        },

        rowToneClass(row) {
            if (row?.has_raised_hand || row?.tone === 'danger') return 'aui-table-row-danger';
            if (row?.tone === 'amber' || row?.statut_code === 'MULTIPLE' || row?.statut_code === 'SANS_TACHE_30') return 'aui-table-row-amber';
            if (row?.is_live_coding_presenter || row?.tone === 'brand' || row?.tone === 'info') return 'aui-table-row-info';
            if (row?.tone === 'success' || row?.statut_code === 'OK') return 'aui-table-row-success';
            return '';
        },

        seatCardClass(row) {
            if (row?.statut_code === 'ABSENT') return 'aui-seat--absent';
            if (row?.has_raised_hand) return 'aui-seat--raised';
            if (row?.is_live_coding_presenter) return 'aui-seat--presenter';
            if (row?.statut_code === 'MULTIPLE' || row?.statut_code === 'SANS_TACHE_30') return 'aui-seat--warning';
            return '';
        },

        avatarRingClass(row) {
            if (row?.has_raised_hand) return 'aui-seat-avatar--danger';
            if (row?.statut_code === 'ABSENT') return 'aui-seat-avatar--absent';
            if (row?.is_live_coding_presenter) return 'aui-seat-avatar--brand';
            if (row?.statut_code === 'MULTIPLE' || row?.statut_code === 'SANS_TACHE_30') return 'aui-seat-avatar--amber';
            return 'aui-seat-avatar--success';
        },

        activityDotStyle(row) {
            if (row?.statut_code === 'ABSENT') return { backgroundColor: 'var(--aui-status-neutral)' };
            if (row?.is_live_coding_presenter) return { backgroundColor: 'var(--aui-brand)', color: 'var(--aui-brand-fg)' };
            if (row?.statut_code === 'MULTIPLE') return { backgroundColor: 'var(--aui-status-danger)' };
            if (row?.statut_code === 'SANS_TACHE_30') return { backgroundColor: 'var(--aui-status-amber)' };
            if (row?.statut_code === 'TRANSITION') return { backgroundColor: 'var(--aui-status-info)' };
            return { backgroundColor: 'var(--aui-status-success)' };
        },

        activityDotIcon(row) {
            if (row?.statut_code === 'ABSENT') return 'fas fa-user-slash';
            if (row?.is_live_coding_presenter) return 'fas fa-chalkboard-teacher';
            if (row?.statut_code === 'MULTIPLE') return 'fas fa-layer-group';
            if (row?.statut_code === 'SANS_TACHE_30') return 'fas fa-hourglass-half';
            if (row?.statut_code === 'TRANSITION') return 'fas fa-exchange-alt';
            return 'fas fa-laptop-code';
        },

        statutLabel(row) {
            if (row?.is_live_coding_presenter) return 'Au tableau';
            return {
                MULTIPLE: 'Doublon (' + (row.in_progress_count || 2) + ' tâches)',
                SANS_TACHE_30: 'Sans tâche >= 30 min',
                TRANSITION: 'Transition < 30 min',
                BESOIN_AIDE: "Besoin d'aide",
                ABSENT: 'Absent',
                OK: 'En travail',
            }[row?.statut_code] || row?.statut_code || '—';
        },

        // Persistance BDD (Préférences & Filtres)
        async saveUiPreferences(patch) {
            if (!this.urls.savePreferences || !window.GappUI?.HttpClient) return;
            try {
                await window.GappUI.HttpClient.post(this.urls.savePreferences, patch);
            } catch (_) {}
        },

        async toggleUrgencyOnly() {
            this.urgencyOnly = !this.urgencyOnly;
            await this.saveUiPreferences({ urgences_only: this.urgencyOnly });
        },

        async setActiviteView(view) {
            if (this.activiteView === view) return;
            this.activiteView = view;
            await this.saveUiPreferences({ activite_view: view });
        },

        async setActiviteGroupBy(groupBy) {
            if (this.activiteGroupBy === groupBy) return;
            this.activiteGroupBy = groupBy;
            await this.saveUiPreferences({ activite_group_by: groupBy });
        },

        async toggleRightPanel() {
            if (!this.hasRightPanelData()) {
                this.rightPanelForceOpen = !this.rightPanelForceOpen;
                return;
            }
            this.rightPanelUserHidden = !this.rightPanelUserHidden;
            await this.saveUiPreferences({ right_panel_hidden: this.rightPanelUserHidden });
        },

        async pinContextFilters(options = {}) {
            if (!this.urls.pinFilter || !window.GappUI?.HttpClient) return;
            const payload = this.persistedContextPayload();
            if (Object.keys(payload).length === 0) {
                await this.unpinContextFilters(options);
                return;
            }
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.pinFilter, {
                    model_name: 'consolePilotage',
                    context_key: 'consolePilotage',
                    filters: payload,
                });
                this.isFilterPinned = Boolean(res?.pinned ?? true);
                this.autoPinFilters = true;
                if (!options.silent && window.GappUI?.Notifier) {
                    window.GappUI.Notifier.success('Filtre fixé pour vos prochaines visites.');
                }
            } catch (_) {}
        },

        async unpinContextFilters(options = {}) {
            if (!this.urls.unpinFilter || !window.GappUI?.HttpClient) return;
            try {
                await window.GappUI.HttpClient.delete(this.urls.unpinFilter, {
                    model_name: 'consolePilotage',
                    context_key: 'consolePilotage',
                });
                this.isFilterPinned = false;
                if (options.disableAutoPin) {
                    this.autoPinFilters = false;
                }
                if (!options.silent && window.GappUI?.Notifier) {
                    window.GappUI.Notifier.info('Filtre détaché.');
                }
            } catch (_) {}
        },

        async togglePinContextFilters() {
            if (this.isFilterPinned) {
                await this.unpinContextFilters({ disableAutoPin: true });
            } else {
                await this.pinContextFilters();
            }
        },

        async resetContextFilters() {
            this.filters.filiere_id = '';
            this.filters.groupe_id = '';
            this.filters.projet_id = '';
            await this.unpinContextFilters({ silent: true });
            if (this.urls.filterOptions && window.GappUI?.HttpClient) {
                try {
                    const opts = await window.GappUI.HttpClient.get(this.urls.filterOptions, {});
                    if (opts) this.filterOptions = opts;
                } catch (_) {}
            }
            await this.fetchSnapshot();
            if (window.GappUI?.Notifier) {
                window.GappUI.Notifier.info('Filtres réinitialisés.');
            }
        },

        async onContextFilterChange(level) {
            if (level === 'filiere') { this.filters.groupe_id = ''; this.filters.projet_id = ''; }
            if (level === 'groupe') { this.filters.projet_id = ''; }
            if (level !== 'projet' && this.urls.filterOptions && window.GappUI?.HttpClient) {
                try {
                    const opts = await window.GappUI.HttpClient.get(this.urls.filterOptions, this.filters);
                    if (opts) this.filterOptions = opts;
                } catch (_) {}
            }
            if (this.autoPinFilters) {
                await this.pinContextFilters({ silent: true });
            }
            await this.fetchSnapshot();
        },

        async fetchSnapshot() {
            if (!this.urls.data || !window.GappUI?.HttpClient) return;
            this.loading = true;
            try {
                const res = await window.GappUI.HttpClient.get(this.urls.data, this.filters);
                if (res && !res.unchanged) {
                    this.snapshot = res;
                    this.isStale = false;
                }
            } finally {
                this.loading = false;
            }
        },

        async checkFreshness() {
            if (!this.urls.checkUpdates || !this.snapshot.version || !window.GappUI?.HttpClient) return;
            try {
                const res = await window.GappUI.HttpClient.get(this.urls.checkUpdates, {
                    ...this.filters,
                    _known_version: this.snapshot.version,
                });
                if (res && res.up_to_date === false) this.isStale = true;
            } catch (_) {}
        },

        async forceRefresh() {
            if (!this.urls.refreshStats || !window.GappUI?.HttpClient) return;
            this.loading = true;
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.refreshStats, this.filters);
                if (res?.snapshot) {
                    this.snapshot = res.snapshot;
                    this.isStale = false;
                }
                if (res?.message && window.GappUI?.Notifier) window.GappUI.Notifier.success(res.message);
            } finally {
                this.loading = false;
            }
        },

        async postAction(url, payload = {}) {
            if (!url || !window.GappUI?.HttpClient) return;
            this.openDropdownId = null;
            try {
                const res = await window.GappUI.HttpClient.post(url, payload);
                if (res?.message && window.GappUI?.Notifier) window.GappUI.Notifier.success(res.message);
                await this.fetchSnapshot();
            } catch (e) {
                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || "Erreur lors de l'action.");
            }
        },

        async confirmCloseSeance(row) {
            if (!window.confirm("Clôturer la saisie d'absence pour la séance " + row.code_seance + ' ?')) return;
            await this.postAction(row.actions.cloturer_url);
        },

        async openTaskDrawer(url) {
            if (!url || !window.GappUI?.HttpClient) return;
            try {
                const data = await window.GappUI.HttpClient.get(url);
                this.drawerTask = data;
                window.Alpine?.store('activeUi')?.openModal('console-task-drawer', {
                    title: data.apprenant_nom + ' — ' + data.tache_titre,
                    subtitle: data.projet_titre || data.etat_nom,
                });
            } catch (e) {
                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || "Impossible d'ouvrir le tiroir.");
            }
        },

        // Modales CRUD V3 natives empilables (zéro iframe)
        openRealisationTachesModal(title, scope = {}, fullUrl = '') {
            this.crudModalFullUrls.realisationTache = fullUrl || '';
            window.Alpine?.store('activeUi')?.openModal('console-crud-realisation-tache', {
                title: title || 'Réalisations Tâches',
            });
            window.dispatchEvent(new CustomEvent('gapp:scope-changed', {
                detail: {
                    channel: 'console.realisationTache',
                    scope: scope || {},
                    forceFetch: true,
                },
            }));
        },

        openEditRealisationTache(id) {
            if (!id) return;
            window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                detail: {
                    entity: 'realisationTache',
                    channel: 'console.realisationTache',
                    id,
                    item: { id },
                },
            }));
        },

        openSuiviAccompagnementsModal(fullUrl = '') {
            this.crudModalFullUrls.suiviAccompagnement = fullUrl || '';
            window.Alpine?.store('activeUi')?.openModal('console-crud-suivi-accompagnement', {
                title: "Suivis d'accompagnement",
            });
            window.dispatchEvent(new CustomEvent('gapp:scope-changed', {
                detail: {
                    channel: 'console.suiviAccompagnement',
                    scope: {},
                    forceFetch: true,
                },
            }));
        },

        openPresenceModal(seanceRow) {
            if (!seanceRow?.seance_formation_id) return;
            this.activePresenceSeance = seanceRow;
            this.crudModalFullUrls.presence = seanceRow.actions?.appel_full_url || '';
            window.Alpine?.store('activeUi')?.openModal('console-crud-presence', {
                title: "Feuille d'appel — " + (seanceRow.code_seance || ''),
                subtitle: seanceRow.groupe_nom || '',
            });
            this.reloadPresenceModal();
        },

        reloadPresenceModal() {
            if (!this.activePresenceSeance?.seance_formation_id) return;
            window.dispatchEvent(new CustomEvent('gapp:scope-changed', {
                detail: {
                    channel: 'console.presence',
                    scope: { seance_formation_id: this.activePresenceSeance.seance_formation_id },
                    forceFetch: true,
                },
            }));
        },
    };
};
</script>
@endonce

<script type="application/json" id="console-pilotage-config">@json($consoleConfig)</script>

<div id="console-pilotage-root"
     class="space-y-3"
     x-data="consolePilotageApp(JSON.parse(document.getElementById('console-pilotage-config').textContent))"
     @click.window="openDropdownId = null"
     @gapp:console-mutated.window="fetchSnapshot()"
     @gapp:saved.window="fetchSnapshot()"
     @pkgabsences:presence-updated.window="fetchSnapshot()">

    {{-- ZONE 1 : Barre de Pilotage (Contexte persisté + Urgences réactif + Assiduité + Fraîcheur) --}}
    <div class="aui-card flex flex-wrap items-center justify-between gap-2.5 px-4 py-2.5">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs"
                  style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);">
                <i class="fas fa-chalkboard"></i>
            </span>
            <h1 class="text-sm font-semibold" style="color: var(--aui-text);">{{ __('Console de Pilotage') }}</h1>

            <template x-if="filterOptions.canFilterFiliere && (filterOptions.filieres || []).length > 0">
                <select class="aui-select aui-select-sm w-44" x-model="filters.filiere_id" @change="onContextFilterChange('filiere')">
                    <option value="">{{ __('Toutes filières') }}</option>
                    <template x-for="f in (filterOptions.filieres || [])" :key="'f-' + f.id">
                        <option :value="String(f.id)" :selected="String(f.id) === String(filters.filiere_id)" x-text="f.label"></option>
                    </template>
                </select>
            </template>

            <template x-if="filterOptions.canFilterGroupe && (filterOptions.groupes || []).length > 0">
                <select class="aui-select aui-select-sm w-44" x-model="filters.groupe_id" @change="onContextFilterChange('groupe')">
                    <option value="">{{ __('Tous groupes') }}</option>
                    <template x-for="g in (filterOptions.groupes || [])" :key="'g-' + g.id">
                        <option :value="String(g.id)" :selected="String(g.id) === String(filters.groupe_id)" x-text="g.label"></option>
                    </template>
                </select>
            </template>

            <template x-if="filterOptions.canFilterProjet && (filterOptions.projets || []).length > 0">
                <select class="aui-select aui-select-sm w-52" x-model="filters.projet_id" @change="onContextFilterChange('projet')">
                    <option value="">{{ __('Tous projets') }}</option>
                    <template x-for="p in (filterOptions.projets || [])" :key="'p-' + p.id">
                        <option :value="String(p.id)" :selected="String(p.id) === String(filters.projet_id)" x-text="p.label"></option>
                    </template>
                </select>
            </template>

            <template x-if="hasActiveContextFilters()">
                <div class="inline-flex items-center gap-1.5">
                    <button type="button"
                            @click="resetContextFilters()"
                            class="aui-btn aui-btn-warning-soft aui-btn-xs font-semibold"
                            title="{{ __('Cliquer pour supprimer le filtre') }}">
                        <i class="fas fa-filter text-[10px]"></i>
                        <span>{{ __('Supprimer filtre') }}</span>
                        <i class="fas fa-times text-[10px]"></i>
                    </button>

                    <button type="button"
                            @click="togglePinContextFilters()"
                            class="aui-btn aui-btn-xs"
                            :class="isFilterPinned ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                            :title="isFilterPinned ? '{{ __('Filtre fixé automatiquement (cliquer pour détacher)') }}' : '{{ __('Fixer ce filtre') }}'">
                        <i class="fas fa-thumbtack text-[10px]"></i>
                        <span x-text="isFilterPinned ? '{{ __('Filtre fixé') }}' : '{{ __('Fixer le filtre') }}'"></span>
                    </button>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    class="aui-btn aui-btn-sm"
                    :class="urgencyOnly ? 'aui-btn-danger-soft font-semibold' : 'aui-btn-secondary'"
                    @click="toggleUrgencyOnly()">
                <i class="fas fa-bolt"></i>
                <span>{{ __('Urgences') }}</span>
                <span class="aui-badge aui-tabular"
                      :class="totalUrgenciesCount() > 0 ? 'aui-badge-danger' : 'aui-badge-neutral'"
                      x-text="totalUrgenciesCount()"></span>
            </button>

            <button type="button"
                    class="aui-btn aui-btn-sm"
                    :class="isRightPanelVisible() ? 'aui-btn-soft' : 'aui-btn-secondary'"
                    @click="toggleRightPanel()"
                    :title="isRightPanelVisible() ? '{{ __('Masquer le panneau Assiduité du jour') }}' : '{{ __('Afficher le panneau Assiduité du jour') }}'">
                <i class="fas" :class="isRightPanelVisible() ? 'fa-eye-slash' : 'fa-user-clock'"></i>
                <span class="hidden sm:inline">{{ __('Assiduité') }}</span>
                <span class="aui-badge aui-tabular"
                      :class="hasRightPanelData() ? 'aui-badge-amber' : 'aui-badge-neutral'"
                      x-text="rightPanelCount()"></span>
            </button>

            <button type="button"
                    @click="toggleLiveSync()"
                    class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] aui-tabular transition"
                    :style="liveSyncEnabled
                        ? { backgroundColor: 'var(--aui-status-success-soft)', borderColor: 'var(--aui-status-success-border)', color: 'var(--aui-status-success-text)' }
                        : { backgroundColor: 'var(--aui-surface-subtle)', borderColor: 'var(--aui-border)', color: 'var(--aui-text-muted)' }"
                    :title="liveSyncEnabled ? '{{ __('Mise à jour automatique toutes les 3 secondes (cliquer pour mettre en pause)') }}' : '{{ __('Temps réel en pause (cliquer pour reprendre)') }}'">
                <span class="h-2 w-2 rounded-full"
                      :class="{ 'animate-pulse': liveSyncEnabled }"
                      :style="{ backgroundColor: liveSyncEnabled ? 'var(--aui-status-success)' : 'var(--aui-status-neutral)' }"></span>
                <span class="hidden sm:inline font-medium" x-text="liveSyncEnabled ? '{{ __('En direct · 3s') }}' : '{{ __('Pause') }}'"></span>
                <strong x-text="snapshot.updated_time || '--:--'"></strong>
            </button>

            <button type="button"
                    :disabled="loading"
                    @click="forceRefresh()"
                    class="aui-btn aui-btn-sm"
                    :class="isStale ? 'aui-btn-warning-soft font-semibold' : 'aui-btn-secondary aui-btn-icon-sm'"
                    :title="isStale ? '{{ __('Nouvelles données disponibles — Mettre à jour') }}' : '{{ __('Actualiser les données') }}'">
                <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }"></i>
                <span x-show="isStale" x-cloak>{{ __('Mettre à jour') }}</span>
            </button>
        </div>
    </div>

    {{-- CORPS : ZONE 2 (Espace Classe & Poste Central 8/12 ou 12/12) + ZONE 3 (Assiduité du jour auto-masquée si vide) --}}
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-12">

        {{-- ZONE 2 : Espace Classe & Poste Central --}}
        <section class="aui-card flex flex-col overflow-hidden"
                 :class="isRightPanelVisible() ? 'lg:col-span-8' : 'lg:col-span-12'">

            {{-- Micro-bandeau 1 ligne Mains levées (affiché uniquement si > 0 et hors onglets Ma Classe / Mains levées) --}}
            <div x-show="tabCountAide() > 0 && !['activite', 'aide'].includes(activeTab)"
                 x-cloak
                 class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2 text-xs"
                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                <div class="flex min-w-0 items-center gap-2 font-semibold">
                    <i class="fas fa-hand-paper shrink-0"></i>
                    <span class="truncate" x-text="raisedHandSummaryText()"></span>
                </div>
                <button type="button"
                        class="aui-btn aui-btn-danger-soft aui-btn-xs shrink-0 font-semibold"
                        @click="activeTab = 'aide'">
                    <span>{{ __('Traiter maintenant') }}</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </button>
            </div>

            {{-- Barre d'onglets underline ActiveUI (4 onglets courts + compteurs réactifs au mode Urgences) --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                <div class="flex items-stretch gap-1 overflow-x-auto" role="tablist">
                    <button type="button"
                            role="tab"
                            class="aui-console-tab"
                            :class="{ 'is-active': activeTab === 'activite' }"
                            :aria-selected="activeTab === 'activite'"
                            @click="activeTab = 'activite'">
                        <i class="fas fa-users text-xs"></i>
                        <span>{{ __('Ma Classe') }}</span>
                        <span class="aui-badge aui-tabular"
                              :class="tabBadgeClassActivite()"
                              x-text="tabCountActivite()"></span>
                    </button>

                    <button type="button"
                            role="tab"
                            class="aui-console-tab"
                            :class="{ 'is-active': activeTab === 'aide' }"
                            :aria-selected="activeTab === 'aide'"
                            @click="activeTab = 'aide'">
                        <i class="fas fa-hand-paper text-xs" :style="tabCountAide() > 0 ? { color: 'var(--aui-status-danger)' } : {}"></i>
                        <span>{{ __('Mains levées') }}</span>
                        <span class="aui-badge aui-tabular"
                              :class="tabCountAide() > 0 ? 'aui-badge-danger' : 'aui-badge-neutral'"
                              x-text="tabCountAide()"></span>
                    </button>

                    <button type="button"
                            role="tab"
                            class="aui-console-tab"
                            :class="{ 'is-active': activeTab === 'encadrement' }"
                            :aria-selected="activeTab === 'encadrement'"
                            @click="activeTab = 'encadrement'"
                            title="{{ __('Ce qui est actuellement au Tableau et ce que font les apprenants') }}">
                        <i class="fas fa-chalkboard-teacher text-xs"></i>
                        <span>{{ __('Tableau') }}</span>
                        <span class="aui-badge aui-badge-brand aui-tabular"
                              x-text="tabLabelEncadrement()"></span>
                    </button>

                    <button type="button"
                            role="tab"
                            class="aui-console-tab"
                            :class="{ 'is-active': activeTab === 'validation' }"
                            :aria-selected="activeTab === 'validation'"
                            @click="activeTab = 'validation'">
                        <i class="fas fa-check-double text-xs"></i>
                        <span>Validation</span>
                        <span class="aui-badge aui-tabular"
                              :class="tabBadgeClassValidation()"
                              x-text="tabCountValidation()"></span>
                    </button>
                </div>

                <div class="flex items-center gap-1.5 py-1.5">
                    <input type="search"
                           x-model="search"
                           class="aui-input aui-input-sm w-44"
                           placeholder="{{ __('Rechercher apprenant...') }}">
                    <div class="aui-segmented" x-show="activeTab === 'activite'">
                        <button type="button"
                                class="aui-segmented-btn"
                                :class="{ 'is-active': activiteView === 'classe' }"
                                @click="setActiviteView('classe')"
                                title="{{ __('Vue Classe') }}">
                            <i class="fas fa-chalkboard"></i>
                            <span class="hidden sm:inline">{{ __('Classe') }}</span>
                        </button>
                        <button type="button"
                                class="aui-segmented-btn"
                                :class="{ 'is-active': activiteView === 'table' }"
                                @click="setActiviteView('table')"
                                title="{{ __('Vue Liste') }}">
                            <i class="fas fa-list"></i>
                            <span class="hidden sm:inline">{{ __('Liste') }}</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Sous-barre contextuelle sobre (filtres rapides + indicateur Urgences actif) --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-2 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">

                {{-- Filtres rapides Ma Classe avec compteurs d'apprenants + sélecteur Grouper par --}}
                <div x-show="activeTab === 'activite'" class="flex flex-1 flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'all' }" @click="activiteFilter = 'all'">
                            <span>{{ __('Tous') }}</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().all + ')'"></span>
                        </button>
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'aide' }" @click="activiteFilter = 'aide'">
                            <i class="fas fa-hand-paper text-[10px]" style="color: var(--aui-status-danger);"></i>
                            <span>{{ __('Mains levées') }}</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().aide + ')'"></span>
                        </button>
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'hors_cadre' }" @click="activiteFilter = 'hors_cadre'">
                            <span>{{ __('Hors cadre') }}</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().hors_cadre + ')'"></span>
                        </button>
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'N1' }" @click="activiteFilter = 'N1'">
                            <span>Parcours-N1</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().N1 + ')'"></span>
                        </button>
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'N2' }" @click="activiteFilter = 'N2'">
                            <span>Parcours-N2</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().N2 + ')'"></span>
                        </button>
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'N3' }" @click="activiteFilter = 'N3'">
                            <span>Parcours-N3</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().N3 + ')'"></span>
                        </button>
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'ABSENT' }" @click="activiteFilter = 'ABSENT'">
                            <span>{{ __('Absents') }}</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().ABSENT + ')'"></span>
                        </button>
                    </div>

                    <div class="inline-flex items-center gap-1.5">
                        <label for="console-group-by" class="text-[11px] font-medium" style="color: var(--aui-text-muted);">
                            <i class="fas fa-layer-group mr-0.5"></i>{{ __('Grouper :') }}
                        </label>
                        <select id="console-group-by"
                                class="aui-select aui-select-sm w-44"
                                :value="activiteGroupBy"
                                @change="setActiviteGroupBy($event.target.value)">
                            <option value="tutoriel" :selected="activiteGroupBy === 'tutoriel'">{{ __('Tutoriel / Tâche') }}</option>
                            <option value="parcours" :selected="activiteGroupBy === 'parcours'">{{ __('Parcours (N1/N2/N3)') }}</option>
                            <option value="situation" :selected="activiteGroupBy === 'situation'">{{ __('Situation / Urgence') }}</option>
                            <option value="groupe" :selected="activiteGroupBy === 'groupe'">{{ __('Cohorte / Groupe') }}</option>
                            <option value="none" :selected="activiteGroupBy === 'none'">{{ __('Aucun (Salle complète)') }}</option>
                        </select>
                    </div>
                </div>

                {{-- Sous-barre Mains levées --}}
                <div x-show="activeTab === 'aide'" x-cloak class="flex items-center gap-2" style="color: var(--aui-text-secondary);">
                    <strong class="aui-tabular" x-text="tabCountAide()"></strong>
                    <span>{{ __("demande(s) d'aide ouverte(s)") }}</span>
                    <template x-if="snapshot.aide?.historique_modal_url">
                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-xs ml-2"
                                @click="openSuiviAccompagnementsModal(snapshot.aide.historique_full_url)">
                            <i class="fas fa-history"></i>
                            <span>{{ __('Historique') }}</span>
                        </button>
                    </template>
                </div>

                {{-- Sous-barre Tableau (ce qui est au Tableau actuellement et ce que font les apprenants) --}}
                <div x-show="activeTab === 'encadrement'" x-cloak class="flex items-center gap-2" style="color: var(--aui-text-secondary);">
                    <i class="fas fa-chalkboard-teacher text-[11px]" style="color: var(--aui-brand);"></i>
                    <span>{{ __('Au Tableau — Activité actuelle, Live Coding & suivi des apprenants') }}</span>
                </div>

                {{-- Filtres rapides Validation --}}
                <div x-show="activeTab === 'validation'" x-cloak class="flex flex-wrap items-center gap-1.5">
                    @foreach([
                        ['all', 'Toutes'],
                        ['p1', 'Live Coding · Tuto'],
                        ['p2', 'Tâche normale'],
                        ['over48', '> 48h'],
                    ] as [$key, $label])
                        <button type="button"
                                class="aui-stat-pill"
                                :class="{ 'is-active': valFilter === '{{ $key }}' }"
                                @click="valFilter = '{{ $key }}'">
                            {{ __($label) }}
                        </button>
                    @endforeach
                </div>

                {{-- Indicateur mode Urgences actif --}}
                <div x-show="urgencyOnly"
                     x-cloak
                     class="inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-[11px] font-semibold"
                     style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                    <i class="fas fa-bolt text-[10px]"></i>
                    <span>{{ __('Filtre Urgences actif') }}</span>
                    <button type="button" class="underline hover:opacity-80" @click="toggleUrgencyOnly()">{{ __('Tout afficher') }}</button>
                </div>
            </div>

            {{-- CORPS SCROLLABLE DE L'ONGLET ACTIF --}}
            <div class="max-h-[72vh] overflow-y-auto p-3.5">

                {{-- ONGLET 1 : MA CLASSE (Vue Classe par défaut + bascule Vue Tableau) --}}
                <div x-show="activeTab === 'activite'" class="space-y-3">
                    {{-- Scène / Bandeau d'ambiance classe --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <div class="flex flex-wrap items-center gap-3" style="color: var(--aui-text-secondary);">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" style="background-color: var(--aui-status-danger);"></span>
                                <strong class="aui-tabular" x-text="filteredActivite().filter(r => r.has_raised_hand).length"></strong>
                                <span>{{ __('main(s) levée(s)') }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" style="background-color: var(--aui-status-success);"></span>
                                <strong class="aui-tabular" x-text="filteredActivite().filter(r => r.statut_code === 'OK' && !r.has_raised_hand).length"></strong>
                                <span>{{ __('en travail') }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" style="background-color: var(--aui-status-amber);"></span>
                                <strong class="aui-tabular" x-text="filteredActivite().filter(r => (r.statut_code === 'MULTIPLE' || r.statut_code === 'SANS_TACHE_30') && !r.has_raised_hand).length"></strong>
                                <span>{{ __('hors cadre') }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" style="background-color: var(--aui-status-neutral);"></span>
                                <strong class="aui-tabular" x-text="absentSeats().length"></strong>
                                <span>{{ __('absent(s)') }}</span>
                            </span>
                        </div>
                        <template x-if="activePresenterRow()">
                            <button type="button"
                                    class="aui-badge aui-badge-brand cursor-pointer"
                                    @click="activeTab = 'encadrement'">
                                <i class="fas fa-chalkboard-teacher"></i>
                                <span x-text="'Au tableau : ' + activePresenterRow().apprenant_nom"></span>
                            </button>
                        </template>
                    </div>

                    <template x-if="filteredActivite().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucun apprenant sur ce filtre.') }}
                        </div>
                    </template>

                    {{-- VUE CLASSE GROUPÉE (Par Tutoriel / Tâche par défaut, ou Parcours / Situation / Groupe / Aucun) --}}
                    <div x-show="activiteView === 'classe' && groupedActivite().length > 0" class="space-y-4">
                        <template x-for="group in groupedActivite()" :key="'grp-c-' + group.key">
                            <div class="space-y-2">
                                {{-- En-tête d'îlot / Groupe de Tutoriel --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-1.5 text-xs"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                    <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                                        <span class="aui-badge shrink-0" :class="group.badgeClass" x-text="group.badge"></span>
                                        <span class="truncate font-semibold" style="color: var(--aui-text);" x-text="group.label"></span>
                                        <span class="aui-badge aui-badge-neutral aui-tabular"
                                              x-text="group.count + ' apprenant' + (group.count > 1 ? 's' : '') + (group.pct !== null ? ' · ' + group.pct + '%' : '')"></span>
                                        <template x-if="group.raisedCount > 0">
                                            <span class="aui-badge aui-badge-danger aui-tabular">
                                                <i class="fas fa-hand-paper text-[9px]"></i>
                                                <span x-text="group.raisedCount"></span>
                                            </span>
                                        </template>
                                    </div>
                                    <div class="inline-flex shrink-0 items-center gap-1.5">
                                        <template x-if="group.tutoUrl">
                                            <a :href="group.tutoUrl"
                                               target="_blank"
                                               rel="noopener"
                                               class="aui-btn aui-btn-ghost aui-btn-xs">
                                                <i class="fas fa-book-open"></i>{{ __('Tuto') }}
                                            </a>
                                        </template>
                                        <template x-if="group.classFullUrl">
                                            <button type="button"
                                                    class="aui-btn aui-btn-secondary aui-btn-xs"
                                                    @click="openRealisationTachesModal(group.label + ' — Classe', group.classScope || {}, group.classFullUrl)">
                                                <i class="fas fa-users"></i>{{ __('Classe') }}
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Postes d'apprenants du groupe --}}
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                                    <template x-for="row in group.rows" :key="'seat-' + group.key + '-' + row.id">
                                        <article class="aui-seat cursor-pointer text-xs"
                                                 :class="seatCardClass(row)"
                                                 @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                            <div class="flex items-center gap-2.5">
                                                {{-- Avatar à double signal : bas-droit = activité, haut-droit = main levée --}}
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                    <span class="aui-avatar-activity-dot"
                                                          :style="activityDotStyle(row)"
                                                          :title="statutLabel(row)">
                                                        <i :class="activityDotIcon(row)"></i>
                                                    </span>
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-avatar-hand-badge"
                                                              :title="'Main levée — ' + (row.aide_source || 'Besoin d\'aide')">
                                                            <i class="fas fa-hand-paper"></i>
                                                        </span>
                                                    </template>
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <div class="truncate font-semibold" style="color: var(--aui-text);" x-text="row.apprenant_nom"></div>
                                                    <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                                        <template x-if="row.parcours_code">
                                                            <span :class="parcoursBadgeClass(row.parcours_code)" x-text="'Parcours-' + row.parcours_code"></span>
                                                        </template>
                                                        <template x-if="row.has_raised_hand">
                                                            <span class="aui-badge aui-badge-danger">
                                                                <i class="fas fa-hand-paper text-[9px]"></i>
                                                                <span>{{ __('Main levée') }}</span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>

                                            <template x-if="row.statut_code !== 'ABSENT'">
                                                <div class="truncate rounded-md px-2 py-1 text-[11px]"
                                                     style="background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);"
                                                     :title="row.aide_tache_titre || row.tache_titre || row.sans_tache_label || '—'"
                                                     x-text="row.aide_tache_titre || row.tache_titre || (row.sans_tache_label ? ('Sans tâche · ' + row.sans_tache_label) : '—')"></div>
                                            </template>

                                            <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5" @click.stop>
                                                <span class="aui-badge"
                                                      :class="row.is_live_coding_presenter ? 'aui-badge-brand' : toneBadgeClass(row.tone)"
                                                      x-text="statutLabel(row)"></span>

                                                <div class="inline-flex items-center gap-1">
                                                    <template x-if="row.has_raised_hand && row.actions?.marquer_traite_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                                @click="postAction(row.actions.marquer_traite_url)">
                                                            <i class="fas fa-check"></i>{{ __('Traité') }}
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.autoriser_parallele_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-warning-soft aui-btn-xs"
                                                                @click="postAction(row.actions.autoriser_parallele_url)">
                                                            <i class="fas fa-check"></i>{{ __('Parallèle') }}
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.taches_modal_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                                                @click="openRealisationTachesModal(row.apprenant_nom + ' — Tâches', row.actions.taches_scope || {}, row.actions.taches_full_url)">
                                                            <i class="fas fa-list"></i>{{ __('Tâches') }}
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </article>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- VUE LISTE GROUPÉE (mêmes groupes de Tutoriel / critère choisi + 3 colonnes max ActiveUI) --}}
                    <div class="aui-table-wrap" x-show="activiteView === 'table' && groupedActivite().length > 0" x-cloak>
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Tâche') }}</th>
                                    <th>{{ __('État en classe') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <template x-for="group in groupedActivite()" :key="'grp-t-' + group.key">
                                <tbody>
                                    <tr style="background-color: var(--aui-surface-subtle);">
                                        <td colspan="3" class="py-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                                                    <span class="aui-badge shrink-0" :class="group.badgeClass" x-text="group.badge"></span>
                                                    <span class="truncate font-semibold" style="color: var(--aui-text);" x-text="group.label"></span>
                                                    <span class="aui-badge aui-badge-neutral aui-tabular"
                                                          x-text="group.count + ' apprenant' + (group.count > 1 ? 's' : '') + (group.pct !== null ? ' · ' + group.pct + '%' : '')"></span>
                                                    <template x-if="group.raisedCount > 0">
                                                        <span class="aui-badge aui-badge-danger aui-tabular">
                                                            <i class="fas fa-hand-paper text-[9px]"></i>
                                                            <span x-text="group.raisedCount"></span>
                                                        </span>
                                                    </template>
                                                </div>
                                                <div class="inline-flex shrink-0 items-center gap-1.5">
                                                    <template x-if="group.tutoUrl">
                                                        <a :href="group.tutoUrl"
                                                           target="_blank"
                                                           rel="noopener"
                                                           class="aui-btn aui-btn-ghost aui-btn-xs">
                                                            <i class="fas fa-book-open"></i>{{ __('Tuto') }}
                                                        </a>
                                                    </template>
                                                    <template x-if="group.classFullUrl">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                                                @click="openRealisationTachesModal(group.label + ' — Classe', group.classScope || {}, group.classFullUrl)">
                                                            <i class="fas fa-users"></i>{{ __('Classe') }}
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>

                                    <template x-for="row in group.rows" :key="'act-t-' + group.key + '-' + row.id">
                                        <tr class="cursor-pointer"
                                            :class="rowToneClass(row)"
                                            @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                            <td>
                                                <div class="flex items-center gap-2.5">
                                                    <div class="aui-seat-avatar-wrap">
                                                        <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                        <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)" :title="statutLabel(row)">
                                                            <i :class="activityDotIcon(row)"></i>
                                                        </span>
                                                        <template x-if="row.has_raised_hand">
                                                            <span class="aui-avatar-hand-badge" :title="'Main levée — ' + (row.aide_source || 'Besoin d\'aide')">
                                                                <i class="fas fa-hand-paper"></i>
                                                            </span>
                                                        </template>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                                            <span x-text="row.apprenant_nom"></span>
                                                            <template x-if="row.parcours_code">
                                                                <span :class="parcoursBadgeClass(row.parcours_code)" x-text="'Parcours-' + row.parcours_code"></span>
                                                            </template>
                                                        </div>
                                                        <div class="text-[11px]" style="color: var(--aui-text-muted);"
                                                             x-text="row.aide_tache_titre || row.tache_titre || (row.sans_tache_label ? ('Sans tâche · ' + row.sans_tache_label) : '—')"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-badge aui-badge-danger">
                                                            <i class="fas fa-hand-paper text-[9px]"></i>
                                                            <span x-text="row.aide_source || 'Main levée'"></span>
                                                        </span>
                                                    </template>
                                                    <span class="aui-badge"
                                                          :class="row.is_live_coding_presenter ? 'aui-badge-brand' : toneBadgeClass(row.tone)"
                                                          x-text="statutLabel(row)"></span>
                                                </div>
                                            </td>
                                            <td class="text-right" @click.stop>
                                                <div class="inline-flex items-center gap-1">
                                                    <template x-if="row.has_raised_hand && row.actions?.marquer_traite_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                                @click="postAction(row.actions.marquer_traite_url)">
                                                            <i class="fas fa-check"></i>{{ __('Traité') }}
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.autoriser_parallele_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-warning-soft aui-btn-xs"
                                                                @click="postAction(row.actions.autoriser_parallele_url)">
                                                            <i class="fas fa-check"></i>{{ __('Parallèle') }}
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.taches_modal_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                                                @click="openRealisationTachesModal(row.apprenant_nom + ' — Tâches', row.actions.taches_scope || {}, row.actions.taches_full_url)">
                                                            <i class="fas fa-list"></i>{{ __('Tâches') }}
                                                        </button>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </template>
                        </table>
                    </div>
                </div>

                {{-- ONGLET 2 : MAINS LEVÉES / BESOIN D'AIDE (Au centre, pleine largeur) --}}
                <div x-show="activeTab === 'aide'" x-cloak class="space-y-3">
                    <template x-if="filteredAide().length === 0">
                        <div class="rounded-lg border border-dashed py-10 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            <i class="fas fa-hand-paper mb-2 block text-lg opacity-50"></i>
                            {{ __("Aucune main levée en attente. Toute la classe avance sereinement.") }}
                        </div>
                    </template>

                    <div class="aui-table-wrap" x-show="filteredAide().length > 0">
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Tâche bloquée') }}</th>
                                    <th>{{ __('Situation cumulée') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredAide()" :key="'aide-c-' + row.id">
                                    <tr class="aui-table-row-danger cursor-pointer"
                                        @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                        <td>
                                            <div class="flex items-center gap-2.5">
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar aui-seat-avatar--danger" x-text="row.avatar_initials || 'AP'"></div>
                                                    <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)" :title="statutLabel(row)">
                                                        <i :class="activityDotIcon(row)"></i>
                                                    </span>
                                                    <span class="aui-avatar-hand-badge" :title="row.source || 'Main levée'">
                                                        <i class="fas fa-hand-paper"></i>
                                                    </span>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="font-semibold" x-text="row.apprenant_nom"></div>
                                                    <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1">
                                                <span class="aui-badge aui-badge-danger">
                                                    <i class="fas fa-hand-paper text-[9px]"></i>
                                                    <span x-text="row.source"></span>
                                                </span>
                                                <span class="aui-badge aui-badge-neutral" x-text="statutLabel(row)"></span>
                                            </div>
                                        </td>
                                        <td class="text-right" @click.stop>
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                                <template x-if="row.actions?.marquer_traite_url">
                                                    <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs" @click="postAction(row.actions.marquer_traite_url)">
                                                        <i class="fas fa-check"></i>{{ __('Traité') }}
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.en_cours_url">
                                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="postAction(row.actions.en_cours_url)">
                                                        <i class="fas fa-play"></i>{{ __('En cours') }}
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.drawer_url">
                                                    <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click="openTaskDrawer(row.actions.drawer_url)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </template>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ONGLET 3 : LIVE CODING & ENCADREMENT --}}
                <div x-show="activeTab === 'encadrement'" x-cloak class="space-y-3">
                    <template x-if="(snapshot.encadrement?.banners || []).length === 0 && filteredEncadrement().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucune tâche en encadrement sur ce périmètre.') }}
                        </div>
                    </template>

                    <template x-for="lc in (snapshot.encadrement?.banners || [])" :key="'lc-' + (lc.tache_affectation_id || lc.tache_id)">
                        <div class="space-y-2.5 rounded-lg border p-3 text-xs"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                    <span :class="parcoursBadgeClass(lc.parcours_code)" x-text="'Parcours-' + lc.parcours_code"></span>
                                    <span x-text="lc.tache_titre"></span>
                                    <template x-if="lc.consult_class_modal_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                                @click="openRealisationTachesModal(lc.tache_titre + ' — Classe', lc.consult_class_scope || {}, lc.consult_class_modal_url)">
                                            <i class="fas fa-users"></i>{{ __('Classe') }}
                                        </button>
                                    </template>
                                </div>
                                <span class="aui-badge aui-tabular"
                                      :class="lc.seuil_atteint ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="lc.progression + '% / ' + lc.seuil + '% (' + lc.realisees_count + '/' + lc.actives_count + ')'"></span>
                            </div>

                            <div class="aui-progress">
                                <div class="aui-progress-bar" :style="{ width: Math.min(100, lc.progression) + '%' }"></div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <template x-if="lc.is_running">
                                    <div class="flex w-full flex-wrap items-center justify-between gap-2">
                                        <span class="font-medium">
                                            <i class="fas fa-video mr-1"></i>
                                            <span x-text="'Live Coding actif — Présentateur : ' + (lc.selected_apprenant_nom || 'Apprenant')"></span>
                                        </span>
                                        <template x-if="lc.valider_lc_url">
                                            <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs" @click="postAction(lc.valider_lc_url)">
                                                <i class="fas fa-check-double"></i>{{ __('Valider Live Coding') }}
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="!lc.is_running">
                                    <div class="flex w-full flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2" x-data="{ seuilVal: lc.seuil, hhmm: lc.date_live_coding_planifiee_hhmm || '' }">
                                            <template x-if="lc.seuil_update_url">
                                                <div class="inline-flex items-center gap-1">
                                                    <input type="number" min="0" max="100" x-model.number="seuilVal" class="aui-input aui-input-sm w-16 text-center aui-tabular">
                                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="postAction(lc.seuil_update_url, { seuil_live_coding: seuilVal })">%</button>
                                                    <template x-if="!lc.seuil_atteint && lc.progression_seuil_cible > 0">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                                @click="postAction(lc.seuil_update_url, { seuil_live_coding: lc.progression_seuil_cible })">
                                                            <i class="fas fa-bolt"></i>
                                                            <span x-text="'Lancer à ' + lc.progression_seuil_cible + '%'"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="lc.live_coding_action_url">
                                                <div class="inline-flex items-center gap-1">
                                                    <input type="time" x-model="hhmm" class="aui-input aui-input-sm w-24 aui-tabular">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-secondary aui-btn-xs"
                                                            :disabled="!hhmm"
                                                            @click="postAction(lc.live_coding_action_url, { heure_minute: hhmm })">
                                                        <i class="fas fa-calendar-check"></i>{{ __('Planifier') }}
                                                    </button>
                                                </div>
                                            </template>
                                        </div>

                                        <template x-if="lc.live_coding_action_url">
                                            <button type="button"
                                                    class="aui-btn aui-btn-primary aui-btn-xs"
                                                    @click="postAction(lc.live_coding_action_url, { lancer_maintenant: true })">
                                                <i class="fas fa-play"></i>{{ __('Lancer Live Coding') }}
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div class="aui-table-wrap" x-show="filteredEncadrement().length > 0">
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Situation') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredEncadrement()" :key="'enc-' + row.id">
                                    <tr class="cursor-pointer"
                                        :class="rowToneClass(row)"
                                        @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                        <td>
                                            <div class="flex items-center gap-2.5">
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-avatar-hand-badge" title="{{ __('Main levée') }}">
                                                            <i class="fas fa-hand-paper"></i>
                                                        </span>
                                                    </template>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                                        <span x-text="row.apprenant_nom"></span>
                                                        <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.etat_nom"></span>
                                                    </div>
                                                    <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-right" @click.stop>
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                                <template x-if="row.actions?.choisir_lc_url">
                                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs"
                                                            @click="postAction(row.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: row.realisation_tache_id })">
                                                        <i class="fas fa-video"></i>{{ __('Présenter') }}
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.pause_url">
                                                    <button type="button" class="aui-btn aui-btn-warning-soft aui-btn-xs" @click="postAction(row.actions.pause_url)">
                                                        <i class="fas fa-pause"></i>{{ __('Pause') }}
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.valider_lc_url">
                                                    <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs" @click="postAction(row.actions.valider_lc_url)">
                                                        <i class="fas fa-check-double"></i>{{ __('Valider Live Coding') }}
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.non_valide_url">
                                                    <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-xs" @click="postAction(row.actions.non_valide_url)">
                                                        <i class="fas fa-ban"></i>{{ __('Non valide') }}
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.drawer_url">
                                                    <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click="openTaskDrawer(row.actions.drawer_url)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </template>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ONGLET 4 : VALIDATION RAPIDE (INBOX ZERO PAIRS) --}}
                <div x-show="activeTab === 'validation'" x-cloak class="space-y-3">
                    <template x-if="filteredValidation().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucune tâche en attente de validation.') }}
                        </div>
                    </template>

                    <div class="aui-table-wrap" x-show="filteredValidation().length > 0">
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Tâche') }}</th>
                                    <th>{{ __('Priorité & Pairs') }}</th>
                                    <th class="text-right">{{ __('Action rapide') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredValidation()" :key="'val-' + row.id">
                                    <tr class="cursor-pointer"
                                        :class="rowToneClass(row)"
                                        @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                        <td>
                                            <div class="flex items-center gap-2.5">
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-avatar-hand-badge" title="{{ __('Main levée') }}">
                                                            <i class="fas fa-hand-paper"></i>
                                                        </span>
                                                    </template>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="font-semibold" x-text="row.apprenant_nom"></div>
                                                    <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1">
                                                <span class="aui-badge" :class="row.priorite === 1 ? 'aui-badge-brand' : 'aui-badge-info'"
                                                      x-text="row.priorite === 1 ? 'Live Coding · Tuto' : 'Tâche normale'"></span>
                                                <template x-if="row.pairs_eligibles_count > 0">
                                                    <span class="aui-badge aui-badge-success aui-tabular" x-text="'Pairs : ' + row.pairs_eligibles_count"></span>
                                                </template>
                                                <template x-if="row.is_over_48h">
                                                    <span class="aui-badge aui-badge-danger">&gt; 48h</span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="text-right" @click.stop>
                                            <div class="inline-flex items-center gap-1">
                                                <template x-if="row.actions?.valider_url">
                                                    <div class="relative inline-flex">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs rounded-r-none"
                                                                @click="postAction(row.actions.valider_url, {
                                                                    target_code: 'VALIDE_INTERMEDIAIRE',
                                                                    avec_pairs: row.pairs_eligibles_count > 0,
                                                                    pairs_target_code: 'VALIDE_INTERMEDIAIRE'
                                                                })">
                                                            <i class="fas fa-check"></i>
                                                            <span x-text="row.pairs_eligibles_count > 0 ? ('Val. interm. + Pairs (' + row.pairs_eligibles_count + ')') : 'Val. intermédiaire'"></span>
                                                        </button>
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs rounded-l-none border-l-0 px-1.5"
                                                                @click.stop="openDropdownId = (openDropdownId === row.id ? null : row.id)">
                                                            <i class="fas fa-chevron-down text-[10px]"></i>
                                                        </button>
                                                        <div x-show="openDropdownId === row.id"
                                                             x-cloak
                                                             class="absolute right-0 top-7 w-60 rounded-lg border p-1 text-left text-xs"
                                                             style="z-index: var(--aui-z-dropdown); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                                                            <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                    @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: false })">
                                                                <i class="fas fa-check-circle"></i>{{ __('Valider (sans pairs)') }}
                                                            </button>
                                                            <template x-if="row.pairs_eligibles_count > 0">
                                                                <div>
                                                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                            @click="postAction(row.actions.valider_url, { target_code: 'VALIDE_INTERMEDIAIRE', avec_pairs: false })">
                                                                        <i class="fas fa-check"></i>{{ __('Validation intermédiaire (sans pairs)') }}
                                                                    </button>
                                                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                            @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'APPROVED' })">
                                                                        <i class="fas fa-check-double"></i>
                                                                        <span x-text="'Valider + Pairs en Validé (' + row.pairs_eligibles_count + ')'"></span>
                                                                    </button>
                                                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                            @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'VALIDE_INTERMEDIAIRE' })">
                                                                        <i class="fas fa-forward"></i>
                                                                        <span x-text="'Valider + Pairs en Val. interm. (' + row.pairs_eligibles_count + ')'"></span>
                                                                    </button>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>
                                                <template x-if="row.actions?.drawer_url">
                                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="openTaskDrawer(row.actions.drawer_url)">
                                                        <i class="fas fa-edit"></i>{{ __('Éditer') }}
                                                    </button>
                                                </template>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        {{-- ZONE 3 : Panneau Droit dédié Assiduité du jour (auto-masqué si vide, masquable manuellement) --}}
        <aside class="flex flex-col gap-3 lg:col-span-4" x-show="isRightPanelVisible()" x-cloak>
            <section class="aui-card flex flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b px-3.5 py-2.5"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex items-center gap-1.5 text-xs font-semibold">
                        <i class="fas fa-user-clock" style="color: var(--aui-status-amber);"></i>
                        <span>{{ __('Assiduité du jour') }}</span>
                        <span class="aui-badge aui-badge-amber aui-tabular"
                              x-text="rightPanelCount() + ' abs.'"></span>
                    </div>
                    <button type="button"
                            class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                            @click="toggleRightPanel()"
                            title="{{ __('Masquer le panneau Assiduité du jour') }}">
                        <i class="fas fa-eye-slash text-[11px]"></i>
                    </button>
                </div>

                <div class="max-h-[72vh] space-y-2.5 overflow-y-auto p-3 text-xs">
                    <template x-if="filteredAbsents().length === 0">
                        <p class="py-6 text-center" style="color: var(--aui-text-muted);">{{ __("Aucune séance ouverte ou absent aujourd'hui.") }}</p>
                    </template>
                    <template x-for="row in filteredAbsents()" :key="'abs-' + row.id">
                        <div class="space-y-1.5 rounded-lg border p-2.5"
                             :class="row.est_cloturee ? '' : 'aui-table-row-amber'"
                             style="border-color: var(--aui-border);">
                            <div class="flex items-center justify-between gap-1 font-semibold">
                                <span x-text="row.groupe_nom + ' · ' + row.code_seance"></span>
                                <span class="aui-badge aui-tabular"
                                      :class="row.est_cloturee ? 'aui-badge-neutral' : 'aui-badge-amber'"
                                      x-text="row.est_cloturee ? 'Clôturée' : ('Validés ' + row.valides_count + '/' + row.total_apprenants)"></span>
                            </div>
                            <template x-if="(row.non_valides_labels || []).length > 0">
                                <div class="text-[11px]" style="color: var(--aui-status-amber-text);">
                                    <strong>{{ __('Non validés :') }}</strong>
                                    <span x-text="row.non_valides_labels.join(', ')"></span>
                                </div>
                            </template>
                            <template x-if="(row.absents_labels || []).length > 0">
                                <div class="text-[11px]" style="color: var(--aui-status-danger-text);">
                                    <strong>{{ __('Absents :') }}</strong>
                                    <span x-text="row.absents_labels.join(', ')"></span>
                                </div>
                            </template>
                            <div class="flex flex-wrap items-center justify-end gap-1 pt-1">
                                <template x-if="row.actions?.appel_modal_url">
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs"
                                            @click="openPresenceModal(row)">
                                        <i class="fas fa-clipboard-check"></i>{{ __('Appel') }}
                                    </button>
                                </template>
                                <template x-if="row.actions?.valider_confirmes_url">
                                    <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            @click="postAction(row.actions.valider_confirmes_url)">
                                        <i class="fas fa-check"></i>{{ __('Valider confirmés') }}
                                    </button>
                                </template>
                                <template x-if="row.actions?.cloturer_url">
                                    <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                            @click="confirmCloseSeance(row)">
                                        <i class="fas fa-lock"></i>{{ __('Clôturer saisie') }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </aside>
    </div>

    {{-- OVERLAY 1 : Tiroir droit d'édition de tâche (<x-ui.drawer>) --}}
    @include('PkgConsolePilotage::consolePilotage._drawer')

    {{-- OVERLAY 2 : Modales CRUD V3 natives empilables (zéro iframe) --}}
    @include('PkgConsolePilotage::consolePilotage._app_modal')
</div>
@endsection
