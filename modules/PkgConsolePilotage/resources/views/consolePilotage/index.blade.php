@extends('layouts.admin-tw')

@section('title', __('Console de Pilotage'))
@section('main_class', 'px-3 py-2.5 sm:px-4')

@section('topbar_title')
    <div class="flex min-w-0 items-center gap-2">
        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs"
              style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);">
            <i class="fas fa-chalkboard"></i>
        </span>
        <h1 class="truncate text-sm font-semibold" style="color: var(--aui-text);">{{ __('Console de Pilotage') }}</h1>
    </div>
@endsection

@section('content')
@php
    $initialTabViews = is_array($initialUiPrefs['tab_views'] ?? null)
        ? $initialUiPrefs['tab_views']
        : [
            'activite' => ($initialUiPrefs['activite_view'] ?? 'classe') === 'table' ? 'table' : 'classe',
            'aide' => 'classe',
            'encadrement' => 'classe',
            'validation' => 'table',
            'assiduite' => 'classe',
        ];

    $normalizeSelectOpts = static function (array $items): array {
        return array_values(array_map(static fn ($item) => [
            'value' => (string) ($item['id'] ?? $item['value'] ?? ''),
            'label' => (string) ($item['label'] ?? $item['nom'] ?? $item['name'] ?? ''),
        ], $items));
    };

    $initialFiliereOptions = $normalizeSelectOpts($filterOptions['filieres'] ?? []);
    $initialGroupeOptions = $normalizeSelectOpts($filterOptions['groupes'] ?? []);
    $initialProjetOptions = $normalizeSelectOpts($filterOptions['projets'] ?? []);
    $showInitialFiliere = !empty($filterOptions['canFilterFiliere']) && !empty($initialFiliereOptions);
    $showInitialGroupe = !empty($filterOptions['canFilterGroupe']) && !empty($initialGroupeOptions);
    $showInitialProjet = !empty($filterOptions['canFilterProjet']) && !empty($initialProjetOptions);

    $ssrActiviteRows = $snapshot['activite'] ?? [];
    $ssrPresents = count(array_filter($ssrActiviteRows, static fn ($r) => ($r['statut_code'] ?? '') !== 'ABSENT'));
    $ssrEnTravail = count(array_filter($ssrActiviteRows, static fn ($r) => ($r['statut_code'] ?? '') === 'OK'));
    $ssrAideCount = count($snapshot['aide']['rows'] ?? []);
    $ssrValCount = count($snapshot['validation'] ?? []);
    $ssrAssiduiteSeances = count($snapshot['absents']['rows'] ?? []);
    $ssrUrgencies = count(array_filter($ssrActiviteRows, static fn ($r) => !empty($r['has_raised_hand']) || !empty($r['is_urgent']) || in_array($r['statut_code'] ?? '', ['MULTIPLE', 'SANS_TACHE_30'], true)))
        + count(array_filter($snapshot['validation'] ?? [], static fn ($r) => !empty($r['is_urgent']) || !empty($r['is_over_48h']) || (int) ($r['priorite'] ?? 2) === 1))
        + count(array_filter($snapshot['absents']['rows'] ?? [], static fn ($r) => empty($r['est_cloturee'])));
    $ssrEncCount = count(array_unique(array_map(
        static fn ($r) => (int) ($r['apprenant_id'] ?? $r['id'] ?? 0),
        array_filter(
            $snapshot['encadrement']['rows'] ?? [],
            static fn ($r) => in_array(strtoupper((string) ($r['etat_code'] ?? '')), ['IN_PROGRESS', 'REVISION_NECESSAIRE'], true)
        )
    )));

    $groupByOptions = [
        ['value' => 'tutoriel', 'label' => __('Tutoriel / Tâche'), 'description' => __('Regroupe la salle par activité en cours')],
        ['value' => 'etat', 'label' => __('Par état'), 'description' => __('En cours, Besoin d\'aide, Doublon, Sans tâche, Absents')],
        ['value' => 'parcours', 'label' => __('Parcours (N1/N2/N3)'), 'description' => __('Imiter, Adapter, Transposer')],
        ['value' => 'situation', 'label' => __('Situation / Urgence'), 'description' => __("Besoin d'aide et hors cadre en tête")],
        ['value' => 'groupe', 'label' => __('Cohorte / Groupe'), 'description' => __('Classement par groupe')],
        ['value' => 'none', 'label' => __('Aucun (Salle complète)'), 'description' => __('Liste continue sans séparation')],
    ];

    $encadrementGroupByOptions = [
        ['value' => 'etat', 'label' => __('Par état'), 'description' => __('Regroupe les apprenants par état de la tâche')],
        ['value' => 'tutoriel', 'label' => __('Tutoriel / Tâche'), 'description' => __('Regroupe par activité en tutorat')],
        ['value' => 'parcours', 'label' => __('Parcours (N1/N2/N3)'), 'description' => __('Imiter, Adapter, Transposer')],
        ['value' => 'groupe', 'label' => __('Cohorte / Groupe'), 'description' => __('Classement par groupe')],
        ['value' => 'none', 'label' => __('Aucun (Liste complète)'), 'description' => __('Affichage continu sans séparation')],
    ];

    $consoleConfig = [
        'initialSnapshot' => $snapshot,
        'filterOptions' => $filterOptions,
        'initialFilters' => $initialFilters,
        'isFilterPinned' => (bool) ($isFilterPinned ?? false),
        'canBulkEdit' => (bool) ($realisationTachePermissions['edit'] ?? false),
        'initialUiPrefs' => [
            'urgences_only' => (bool) ($initialUiPrefs['urgences_only'] ?? false),
            'right_panel_hidden' => (bool) ($initialUiPrefs['right_panel_hidden'] ?? false),
            'activite_view' => $initialTabViews['activite'] ?? 'classe',
            'tab_views' => array_merge([
                'activite' => 'classe',
                'aide' => 'classe',
                'encadrement' => 'classe',
                'validation' => 'table',
                'assiduite' => 'classe',
            ], $initialTabViews),
            'activite_group_by' => $initialUiPrefs['activite_group_by'] ?? 'tutoriel',
            'encadrement_group_by' => $initialUiPrefs['encadrement_group_by'] ?? 'etat',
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
    gap: 0.42rem;
    height: 2.55rem;
    padding: 0 0.8rem;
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
    gap: 0.48rem;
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
.aui-seat--selected {
    border-color: var(--aui-brand) !important;
    box-shadow: 0 0 0 2px var(--aui-brand-ring), var(--aui-shadow-sm);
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
.aui-seat-task {
    padding: 0.1rem 0;
    color: var(--aui-text);
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.38;
    white-space: normal;
    word-break: break-word;
}
.aui-seat-avatar-wrap {
    position: relative;
    width: 2.4rem;
    height: 2.4rem;
    flex-shrink: 0;
}
.aui-seat-avatar {
    width: 2.4rem;
    height: 2.4rem;
    border-radius: 9999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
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
    width: 1.1rem;
    height: 1.1rem;
    border-radius: 9999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.54rem;
    border: 2px solid var(--aui-surface);
    color: #ffffff;
}
.aui-avatar-hand-badge {
    position: absolute;
    right: -5px;
    top: -5px;
    width: 1.3rem;
    height: 1.3rem;
    border-radius: 9999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.6rem;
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
.aui-console-table-wrap {
    width: 100%;
    overflow: visible;
    border: 1px solid var(--aui-border);
    border-radius: var(--aui-radius-lg);
    background-color: var(--aui-surface);
}
.aui-console-table-wrap .aui-table thead th {
    position: static;
}
.aui-console-table-wrap .aui-table thead tr:first-child th:first-child {
    border-top-left-radius: var(--aui-radius-lg);
}
.aui-console-table-wrap .aui-table thead tr:first-child th:last-child {
    border-top-right-radius: var(--aui-radius-lg);
}
</style>

<script>
window.consolePilotageApp = function (cfg) {
    const rawViews = cfg.initialUiPrefs?.tab_views || {};
    const normalizeView = (val, fallback) => (val === 'classe' || val === 'table') ? val : fallback;

    return {
        snapshot: cfg.initialSnapshot || {},
        filterOptions: cfg.filterOptions || {},
        filters: Object.assign({ filiere_id: '', groupe_id: '', projet_id: '' }, cfg.initialFilters || {}),
        isFilterPinned: Boolean(cfg.isFilterPinned),
        canBulkEdit: Boolean(cfg.canBulkEdit),
        autoPinFilters: true,
        urls: cfg.urls || {},
        activeTab: 'activite',
        tabViews: {
            activite: normalizeView(rawViews.activite ?? cfg.initialUiPrefs?.activite_view, 'classe'),
            aide: normalizeView(rawViews.aide, 'classe'),
            encadrement: normalizeView(rawViews.encadrement, 'classe'),
            validation: normalizeView(rawViews.validation, 'table'),
            assiduite: normalizeView(rawViews.assiduite, 'classe'),
        },
        activiteGroupBy: ['tutoriel', 'etat', 'parcours', 'situation', 'groupe', 'none'].includes(cfg.initialUiPrefs?.activite_group_by)
            ? cfg.initialUiPrefs.activite_group_by
            : 'tutoriel',
        encadrementGroupBy: ['etat', 'tutoriel', 'parcours', 'groupe', 'none'].includes(cfg.initialUiPrefs?.encadrement_group_by)
            ? cfg.initialUiPrefs.encadrement_group_by
            : 'etat',
        activiteFilter: 'all',
        valFilter: 'all',
        urgencyOnly: Boolean(cfg.initialUiPrefs?.urgences_only),
        selectedStudentId: null,
        studentTaskContextOverride: null,
        search: '',
        openDropdownId: null,
        busyActions: {},
        jobProgress: { active: false, token: null, label: '', progress: 0 },
        alpineReady: false,
        loading: false,
        isStale: false,
        liveSyncEnabled: true,
        livePollIntervalMs: 3000,
        _liveTimer: null,
        _liveInFlight: false,
        _liveErrorCount: 0,
        _liveTickCount: 0,
        activePresenceSeance: null,
        crudModalFullUrls: {
            realisationTache: '',
            suiviAccompagnement: '',
            presence: '',
        },

        init() {
            this.alpineReady = true;
            this._onVisibilityOrFocus = () => {
                if (!document.hidden && this.liveSyncEnabled) {
                    this.pollLive();
                }
            };
            document.addEventListener('visibilitychange', this._onVisibilityOrFocus);
            window.addEventListener('focus', this._onVisibilityOrFocus);
            this.ensureVisibleTab();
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

        // Vue Cadres | Liste indépendante par onglet
        currentTabView() {
            return this.tabViews[this.activeTab] || 'classe';
        },

        async setCurrentTabView(view) {
            if (!['classe', 'table'].includes(view)) return;
            const tab = this.activeTab || 'activite';
            if (this.tabViews[tab] === view) return;
            this.tabViews = { ...this.tabViews, [tab]: view };
            await this.saveUiPreferences({ tab_views: { [tab]: view } });
        },

        setActiveTab(tab) {
            if (tab === 'aide' && this.tabCountAide() === 0) {
                this.activeTab = 'activite';
                return;
            }
            this.activeTab = tab;
            this.studentTaskContextOverride = null;
            if (tab === 'assiduite') {
                this.clearSelectedStudent();
            }
        },

        ensureVisibleTab() {
            if (this.activeTab === 'aide' && this.tabCountAide() === 0) {
                this.activeTab = 'activite';
            }
            if (this.activiteFilter === 'aide' && this.activiteFilterCounts().aide === 0) {
                this.activiteFilter = 'all';
            }
            if (this.selectedStudentId !== null && !this.selectedStudent()) {
                this.selectedStudentId = null;
                this.studentTaskContextOverride = null;
            }
        },

        shouldPauseLivePoll() {
            if (!this.liveSyncEnabled || document.hidden || this.loading || this._liveInFlight) {
                return true;
            }
            if (this.openDropdownId !== null || Object.keys(this.busyActions).length > 0 || this.jobProgress.active) {
                return true;
            }
            const root = document.getElementById('console-pilotage-root');
            if (root && root.querySelector('[role="combobox"][aria-expanded="true"]')) {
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
                    this.ensureVisibleTab();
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

        formatTaskLabel(ordre, titre) {
            const clean = String(titre || '').trim();
            if (!clean) return '—';
            if (ordre !== null && ordre !== undefined && String(ordre).trim() !== '') {
                return '#' + ordre + ' · ' + clean;
            }
            return clean;
        },

        showProjectOnTasks() {
            return String(this.filters?.projet_id || '').trim() === '';
        },

        cleanProjectLabel(titre) {
            const clean = String(titre || '').trim();
            return (clean && clean !== '-') ? clean : '';
        },

        // Helpers options ActiveUI auiSelect
        selectOptionsFrom(list) {
            return (list || []).map((item) => ({
                value: String(item.id ?? item.value ?? ''),
                label: String(item.label ?? item.nom ?? item.name ?? ''),
            }));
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
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.projet_titre, r.parcours_code, r.statut_code, r.aide_source, r.groupe_nom]);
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
                    groups.push(makeGroup({ key: 'none-active', label: 'Postes actifs en salle', badge: 'Salle', badgeClass: 'aui-badge-info' }, presents));
                }
                if (absents.length > 0) {
                    groups.push(makeGroup({ key: 'none-absent', label: 'Places vides · Absents du jour', badge: 'Absents', badgeClass: 'aui-badge-neutral', isAbsentGroup: true }, absents));
                }
                return groups;
            }

            if (mode === 'tutoriel') {
                const horsCadre = presents.filter((r) => r.statut_code === 'MULTIPLE' || r.statut_code === 'SANS_TACHE_30');
                const transition = presents.filter((r) => r.statut_code === 'TRANSITION');
                const withTask = presents.filter((r) => !['MULTIPLE', 'SANS_TACHE_30', 'TRANSITION'].includes(r.statut_code));

                if (horsCadre.length > 0) {
                    groups.push(makeGroup({ key: 'tuto-hors-cadre', label: 'Hors cadre · Doublons & Inactifs >= 30 min', badge: 'Urgent', badgeClass: 'aui-badge-amber' }, horsCadre));
                }

                const byTask = new Map();
                const parcoursRank = { N1: 1, N2: 2, N3: 3, AUTRE: 4, '': 5 };
                withTask.forEach((r) => {
                    const key = r.tache_id ? ('tache-' + r.tache_id) : ('titre-' + (r.tache_titre || 'sans-tache'));
                    if (!byTask.has(key)) {
                        byTask.set(key, {
                            key,
                            label: this.formatTaskLabel(r.tache_ordre, r.tache_titre || 'Activité en cours'),
                            ordre: r.tache_ordre ?? 9999,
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
                    groups.push(makeGroup({ key: 'tuto-transition', label: 'Transition (< 30 min sans tâche active)', badge: 'Transition', badgeClass: 'aui-badge-info' }, transition));
                }
                if (absents.length > 0) {
                    groups.push(makeGroup({ key: 'tuto-absent', label: 'Places vides · Absents du jour', badge: 'Absents', badgeClass: 'aui-badge-neutral', isAbsentGroup: true }, absents));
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

            if (mode === 'etat') {
                const defs = [
                    { key: 'e-hand', label: "Besoin d'aide", badge: 'Aide', badgeClass: 'aui-badge-danger', fn: (r) => r.has_raised_hand },
                    { key: 'e-mul', label: 'Doublons (2+ tâches en cours)', badge: 'Doublon', badgeClass: 'aui-badge-danger', fn: (r) => !r.has_raised_hand && r.statut_code === 'MULTIPLE' },
                    { key: 'e-lc', label: 'Live Coding actif', badge: 'Live Coding', badgeClass: 'aui-badge-brand', fn: (r) => !r.has_raised_hand && r.is_live_coding_presenter },
                    { key: 'e-ok', label: 'En cours', badge: 'En cours', badgeClass: 'aui-badge-success', fn: (r) => !r.has_raised_hand && !r.is_live_coding_presenter && r.statut_code === 'OK' },
                    { key: 'e-idle', label: 'Sans tâche >= 30 min', badge: 'Inactif', badgeClass: 'aui-badge-amber', fn: (r) => !r.has_raised_hand && r.statut_code === 'SANS_TACHE_30' },
                    { key: 'e-tr', label: 'Transition (< 30 min)', badge: 'Transition', badgeClass: 'aui-badge-info', fn: (r) => !r.has_raised_hand && r.statut_code === 'TRANSITION' },
                ];
                defs.forEach((d) => {
                    const list = presents.filter(d.fn);
                    if (list.length > 0) groups.push(makeGroup(d, list));
                });
                if (absents.length > 0) {
                    groups.push(makeGroup({ key: 'e-abs', label: 'Absents du jour', badge: 'Absents', badgeClass: 'aui-badge-neutral', isAbsentGroup: true }, absents));
                }
                return groups;
            }

            if (mode === 'situation') {
                const defs = [
                    { key: 's-hand', label: "Besoin d'aide", badge: 'Prioritaire', badgeClass: 'aui-badge-danger', fn: (r) => r.has_raised_hand },
                    { key: 's-mul', label: 'Doublons (2+ tâches en cours)', badge: 'Doublon', badgeClass: 'aui-badge-danger', fn: (r) => !r.has_raised_hand && r.statut_code === 'MULTIPLE' },
                    { key: 's-idle', label: 'Sans tâche >= 30 min', badge: 'Inactif', badgeClass: 'aui-badge-amber', fn: (r) => !r.has_raised_hand && r.statut_code === 'SANS_TACHE_30' },
                    { key: 's-lc', label: 'Live Coding actif', badge: 'Live Coding', badgeClass: 'aui-badge-brand', fn: (r) => !r.has_raised_hand && r.is_live_coding_presenter },
                    { key: 's-ok', label: 'En cours conforme', badge: 'En cours', badgeClass: 'aui-badge-success', fn: (r) => !r.has_raised_hand && !r.is_live_coding_presenter && r.statut_code === 'OK' },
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
                        groups.push(makeGroup({ key: bucket.key, label: bucket.label, badge: 'Groupe', badgeClass: 'aui-badge-brand' }, bucket.list));
                    });
                return groups;
            }

            return groups;
        },

        filteredAide() {
            return (this.snapshot.aide?.rows || []).filter((r) =>
                this.matchesSearch([r.apprenant_nom, r.tache_titre, r.projet_titre, r.source])
            );
        },

        filteredEncadrement() {
            return (this.snapshot.encadrement?.rows || []).filter((r) => {
                if (this.urgencyOnly && !(r.is_urgent || r.is_presenter || r.has_raised_hand)) return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.projet_titre, r.etat_nom, r.groupe_nom, r.parcours_code]);
            });
        },

        groupedEncadrement() {
            const rows = this.filteredEncadrement();
            if (!rows.length) return [];

            const total = rows.length;
            const makeGroup = (meta, list) => ({
                key: meta.key,
                label: meta.label,
                badge: meta.badge || '',
                badgeClass: meta.badgeClass || 'aui-badge-neutral',
                count: list.length,
                pct: total > 0 ? Math.round((list.length / total) * 100) : null,
                rows: list,
            });

            const mode = this.encadrementGroupBy || 'etat';

            if (mode === 'none') {
                return [makeGroup({ key: 'enc-all', label: 'Tous les apprenants en tutorat', badge: 'En tutorat', badgeClass: 'aui-badge-brand' }, rows)];
            }

            if (mode === 'etat') {
                const byEtat = new Map();
                const etatOrder = (r) => {
                    if (r.is_presenter) return 5;
                    const code = String(r.etat_code || '').toUpperCase();
                    if (code === 'BESOIN_AIDE' || r.has_raised_hand) return 10;
                    if (code === 'IN_PROGRESS') return 20;
                    if (code === 'REVISION_NECESSAIRE') return 25;
                    if (code === 'PAUSED') return 30;
                    if (code === 'TO_APPROVE' || code === 'EN_EVALUATION') return 40;
                    if (code === 'TODO' || code === 'NOT_STARTED') return 50;
                    if (code === 'VALIDE_INTERMEDIAIRE' || code === 'APPROVED') return 60;
                    return 70;
                };
                rows.forEach((r) => {
                    const label = r.is_presenter ? 'Présentateur Live Coding' : (r.etat_nom || r.etat_code || 'Autre état');
                    const key = 'enc-etat-' + (r.is_presenter ? 'presenter' : (r.etat_code || label));
                    if (!byEtat.has(key)) {
                        byEtat.set(key, {
                            key,
                            label,
                            badge: r.is_presenter ? 'Live Coding' : (r.etat_nom || 'État'),
                            badgeClass: r.is_presenter ? 'aui-badge-brand' : this.toneBadgeClass(r.tone),
                            rank: etatOrder(r),
                            list: [],
                        });
                    }
                    byEtat.get(key).list.push(r);
                });
                return Array.from(byEtat.values())
                    .sort((a, b) => (a.rank !== b.rank ? a.rank - b.rank : a.label.localeCompare(b.label, 'fr')))
                    .map((b) => makeGroup(b, b.list));
            }

            if (mode === 'tutoriel') {
                const byTask = new Map();
                rows.forEach((r) => {
                    const key = r.tache_id ? ('enc-t-' + r.tache_id) : ('enc-tt-' + (r.tache_titre || 'tache'));
                    if (!byTask.has(key)) {
                        byTask.set(key, {
                            key,
                            label: this.formatTaskLabel(r.tache_ordre, r.tache_titre || 'Tâche'),
                            ordre: r.tache_ordre ?? 9999,
                            badge: r.parcours_code ? ('Parcours-' + r.parcours_code) : 'Tâche',
                            badgeClass: r.parcours_code ? this.parcoursBadgeClass(r.parcours_code) : 'aui-badge-neutral',
                            list: [],
                        });
                    }
                    byTask.get(key).list.push(r);
                });
                return Array.from(byTask.values())
                    .sort((a, b) => (a.ordre !== b.ordre ? a.ordre - b.ordre : a.label.localeCompare(b.label, 'fr')))
                    .map((b) => makeGroup(b, b.list));
            }

            if (mode === 'parcours') {
                const defs = [
                    { key: 'enc-n1', label: 'Parcours-N1 · Imiter (Tutoriels)', badge: 'Parcours-N1', badgeClass: 'aui-parcours-badge-n1', fn: (r) => r.parcours_code === 'N1' },
                    { key: 'enc-n2', label: 'Parcours-N2 · Prototype & Live Coding', badge: 'Parcours-N2', badgeClass: 'aui-parcours-badge-n2', fn: (r) => r.parcours_code === 'N2' },
                    { key: 'enc-n3', label: 'Parcours-N3 · Réalisation', badge: 'Parcours-N3', badgeClass: 'aui-parcours-badge-n3', fn: (r) => r.parcours_code === 'N3' },
                    { key: 'enc-au', label: 'Phase non définie', badge: 'Autre', badgeClass: 'aui-badge-neutral', fn: (r) => !['N1', 'N2', 'N3'].includes(r.parcours_code) },
                ];
                return defs.map((d) => ({ d, list: rows.filter(d.fn) })).filter((x) => x.list.length > 0).map((x) => makeGroup(x.d, x.list));
            }

            if (mode === 'groupe') {
                const byGrp = new Map();
                rows.forEach((r) => {
                    const name = r.groupe_nom || 'Sans groupe';
                    const key = 'enc-grp-' + (r.groupe_id || name);
                    if (!byGrp.has(key)) byGrp.set(key, { key, label: name, list: [] });
                    byGrp.get(key).list.push(r);
                });
                return Array.from(byGrp.values())
                    .sort((a, b) => a.label.localeCompare(b.label, 'fr'))
                    .map((b) => makeGroup({ key: b.key, label: b.label, badge: 'Groupe', badgeClass: 'aui-badge-brand' }, b.list));
            }

            return [makeGroup({ key: 'enc-all', label: 'En tutorat', badge: 'En tutorat', badgeClass: 'aui-badge-brand' }, rows)];
        },

        filteredValidation(ignoreSubFilter = false) {
            return (this.snapshot.validation || []).filter((r) => {
                if (this.urgencyOnly && !(r.is_urgent || r.is_over_48h || r.priorite === 1)) return false;
                if (!ignoreSubFilter) {
                    if (this.valFilter === 'live_coding' && !r.has_live_coding) return false;
                    if (this.valFilter === 'standard' && r.has_live_coding) return false;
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
                    if (!(!r.est_cloturee || hasAbsents || hasUnverified)) return false;
                }
                return this.matchesSearch([
                    r.groupe_nom,
                    r.code_seance,
                    ...(r.absents_labels || []),
                    ...(r.non_valides_labels || []),
                ]);
            });
        },

        // Action groupée « Éditer (N) » sur toute liste filtrée/recherchée (modale native Gapp V3 Bulk Edit + Discussion)
        bulkTargetsFromRows(rows) {
            const ids = [];
            const items = [];
            const seen = new Set();

            const pushTask = (rtId, row, tacheId = null, tacheTitre = '') => {
                const numericId = Number(rtId || 0);
                if (numericId <= 0 || seen.has(numericId)) return;
                seen.add(numericId);
                ids.push(numericId);
                items.push({
                    id: numericId,
                    apprenant_id: row?.apprenant_id ?? null,
                    apprenant_nom: row?.apprenant_nom || 'Apprenant',
                    tache_id: tacheId ?? row?.tache_id ?? null,
                    tache_titre: tacheTitre || row?.tache_titre || row?.aide_tache_titre || '',
                    formateur_id: row?.formateur_id ?? null,
                });
            };

            (rows || []).forEach((row) => {
                if (Array.isArray(row?.decorated_in_progress_taches) && row.decorated_in_progress_taches.length > 0) {
                    row.decorated_in_progress_taches.forEach((t) => {
                        pushTask(t.realisation_tache_id, { ...row, formateur_id: t.formateur_id ?? row.formateur_id }, t.tache_id, t.tache_titre);
                    });
                } else {
                    const rtId = row?.actions?.realisation_tache_id ?? row?.realisation_tache_id ?? null;
                    pushTask(rtId, row);
                }
            });

            return { ids, items };
        },

        visibleBulkTargets() {
            if (this.activeTab === 'activite') return this.bulkTargetsFromRows(this.filteredActivite());
            if (this.activeTab === 'aide') return this.bulkTargetsFromRows(this.filteredAide());
            if (this.activeTab === 'encadrement') return this.bulkTargetsFromRows(this.filteredEncadrement());
            if (this.activeTab === 'validation') return this.bulkTargetsFromRows(this.filteredValidation());
            return { ids: [], items: [] };
        },

        openBulkEditForVisibleList(customRows = null) {
            if (!this.canBulkEdit) return;
            const target = customRows ? this.bulkTargetsFromRows(customRows) : this.visibleBulkTargets();
            if (!target.ids.length) return;

            window.dispatchEvent(new CustomEvent('gapp:open-bulk-edit', {
                detail: {
                    entity: 'realisationTache',
                    channel: 'console.realisationTache',
                    ids: target.ids,
                    items: target.items,
                    lockedFields: [],
                    editableFields: [],
                },
            }));
        },

        // Compteurs réactifs des 5 onglets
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
            return (this.snapshot.aide?.rows || []).length;
        },

        tabCountEncadrement() {
            const activeRows = this.filteredEncadrement().filter((r) =>
                ['IN_PROGRESS', 'REVISION_NECESSAIRE'].includes(String(r.etat_code || '').toUpperCase())
            );
            const ids = new Set(activeRows.map((r) => Number(r.apprenant_id || r.id || 0)).filter((id) => id > 0));
            return ids.size;
        },

        tabBadgeClassEncadrement() {
            return this.tabCountEncadrement() > 0 ? 'aui-badge-amber' : 'aui-badge-neutral';
        },

        tabCountValidation() {
            return this.filteredValidation(true).length;
        },

        tabBadgeClassValidation() {
            const rows = this.filteredValidation(true);
            if (rows.some((r) => r.is_over_48h)) return 'aui-badge-danger';
            return rows.length > 0 ? 'aui-badge-info' : 'aui-badge-neutral';
        },

        tabCountAssiduiteSeances() {
            return (this.snapshot.absents?.rows || []).length;
        },

        assiduiteAbsentsCount() {
            return this.filteredAbsents().reduce((sum, r) => sum + (r.absents_labels || []).length, 0);
        },

        assiduiteTabBadgeClass() {
            const rows = this.filteredAbsents();
            if (rows.some((r) => !r.est_cloturee) || this.assiduiteAbsentsCount() > 0) {
                return 'aui-badge-amber';
            }
            return 'aui-badge-neutral';
        },

        totalUrgenciesCount() {
            const actUrg = (this.snapshot.activite || []).filter((r) => this.isActiviteUrgent(r)).length;
            const valUrg = (this.snapshot.validation || []).filter((r) => r.is_urgent || r.is_over_48h || r.priorite === 1).length;
            const absUrg = (this.snapshot.absents?.rows || []).filter((r) => !r.est_cloturee).length;
            return actUrg + valUrg + absUrg;
        },

        // Panneau droit split 100 % dédié aux tâches de l'apprenant sélectionné
        selectStudent(row, preferredContext = null) {
            const aid = Number(row?.apprenant_id || 0);
            if (aid <= 0) return;
            if (this.selectedStudentId === aid && preferredContext === null) {
                this.clearSelectedStudent();
                return;
            }
            this.selectedStudentId = aid;
            this.studentTaskContextOverride = preferredContext;
        },

        isStudentSelected(row) {
            const aid = Number(row?.apprenant_id || 0);
            return aid > 0 && this.selectedStudentId === aid;
        },

        clearSelectedStudent() {
            this.selectedStudentId = null;
            this.studentTaskContextOverride = null;
        },

        selectedStudent() {
            if (this.selectedStudentId === null) return null;
            const map = this.snapshot.student_tasks || {};
            return map[String(this.selectedStudentId)] || null;
        },

        resolvedStudentTaskContext() {
            const student = this.selectedStudent();
            if (!student) return 'all';
            if (this.studentTaskContextOverride && Array.isArray(student.tasks?.[this.studentTaskContextOverride])) {
                return this.studentTaskContextOverride;
            }
            return 'all';
        },

        selectedStudentTasks() {
            const student = this.selectedStudent();
            if (!student) return [];
            const ctx = this.resolvedStudentTaskContext();
            return Array.isArray(student.tasks?.[ctx]) ? student.tasks[ctx] : (student.tasks?.all || []);
        },

        selectedStudentContextLabel() {
            return {
                all: 'Toutes',
                aide: 'Problème / Aide',
                en_cours: 'Tâche en cours',
                encadrement: 'En tutorat',
                validation: 'À valider',
            }[this.resolvedStudentTaskContext()] || 'Tâches';
        },

        selectedStudentContextTabs() {
            const student = this.selectedStudent();
            if (!student) return [];
            const counts = student.counts || {};
            const categoryDefs = [
                { key: 'aide', label: 'Problème', icon: 'fas fa-hand-paper', iconStyle: { color: 'var(--aui-status-danger)' }, count: Number(counts.aide || 0) },
                { key: 'en_cours', label: 'En cours', icon: 'fas fa-laptop-code', iconStyle: {}, count: Number(counts.en_cours || 0) },
                { key: 'encadrement', label: 'En tutorat', icon: 'fas fa-chalkboard-teacher', iconStyle: {}, count: Number(counts.encadrement || 0) },
                { key: 'validation', label: 'À valider', icon: 'fas fa-check-double', iconStyle: {}, count: Number(counts.validation || 0) },
            ].filter((d) => d.count > 0);

            if (categoryDefs.length <= 1) {
                return [];
            }

            return [
                { key: 'all', label: 'Toutes', icon: 'fas fa-layer-group', iconStyle: {}, count: Number(counts.all || 0) },
                ...categoryDefs,
            ];
        },

        isRightPanelVisible() {
            return Boolean(this.selectedStudent());
        },

        // Grille adaptative (4 colonnes pleine largeur, 2-3 colonnes en split)
        cardsGridClass() {
            return this.isRightPanelVisible()
                ? 'grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-2 2xl:grid-cols-3'
                : 'grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4';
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
            if (row?.is_live_coding_presenter) return 'Live Coding actif';
            return {
                MULTIPLE: 'Doublon (' + (row.in_progress_count || 2) + ' tâches)',
                SANS_TACHE_30: 'Sans tâche >= 30 min',
                TRANSITION: 'Transition < 30 min',
                BESOIN_AIDE: "Besoin d'aide",
                ABSENT: 'Absent',
                OK: 'En cours',
            }[row?.statut_code] || row?.statut_code || '—';
        },

        // Suivi individuel d'état « En cours » (spinner + anti double-clic)
        isActionBusy(actionKey) {
            return Boolean(actionKey && this.busyActions[actionKey]);
        },

        setActionBusy(actionKey, busy) {
            if (!actionKey) return;
            const next = { ...this.busyActions };
            if (busy) {
                next[actionKey] = true;
            } else {
                delete next[actionKey];
            }
            this.busyActions = next;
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

        async setActiviteGroupBy(groupBy) {
            if (!groupBy || this.activiteGroupBy === groupBy) return;
            this.activiteGroupBy = groupBy;
            await this.saveUiPreferences({ activite_group_by: groupBy });
        },

        async setEncadrementGroupBy(groupBy) {
            if (!groupBy || this.encadrementGroupBy === groupBy) return;
            this.encadrementGroupBy = groupBy;
            await this.saveUiPreferences({ encadrement_group_by: groupBy });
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

        async onContextFilterChange(level, nextValue) {
            const normalized = String(nextValue ?? '');
            const key = level + '_id';
            if (String(this.filters[key] || '') === normalized) return;
            this.filters[key] = normalized;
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

        async handleGappSaved(event) {
            const detail = event?.detail || {};
            if (detail.traitement_token) {
                await this.trackBackgroundJob(detail.traitement_token, detail.mode === 'bulk' ? 'Modification en masse en cours...' : 'Traitement en cours...');
                return;
            }
            if (this.jobProgress.active) {
                return;
            }
            await this.fetchSnapshot();
        },

        handleJobProgress(event) {
            const d = event?.detail || {};
            if (!d.token) return;
            if (d.active) {
                this.jobProgress = {
                    active: true,
                    token: d.token,
                    label: d.label || this.jobProgress.label || 'Traitement en cours...',
                    progress: Number(d.progress ?? 0),
                };
            } else if (this.jobProgress.token === d.token || !this.jobProgress.token) {
                this.jobProgress = { active: false, token: null, label: '', progress: d.done ? 100 : 0 };
            }
        },

        async trackBackgroundJob(token, initialLabel = 'Traitement en cours...') {
            if (!token) return;
            this.jobProgress = {
                active: true,
                token,
                label: initialLabel,
                progress: 0,
            };
            const poller = window.GappUI?.TraitementPoller;
            if (!poller || typeof poller.track !== 'function') {
                await this.fetchSnapshot();
                this.jobProgress = { active: false, token: null, label: '', progress: 0 };
                return;
            }
            try {
                await poller.track(token, {
                    onProgress: ({ label, progress }) => {
                        this.jobProgress = {
                            active: true,
                            token,
                            label: label || initialLabel,
                            progress: Number(progress ?? 0),
                        };
                    },
                    onDone: async () => {
                        this.jobProgress = { active: false, token: null, label: '', progress: 100 };
                        await this.refreshAfterJob();
                    },
                    onError: (msg) => {
                        this.jobProgress = { active: false, token: null, label: '', progress: 0 };
                        if (window.GappUI?.Notifier) {
                            window.GappUI.Notifier.error(msg || 'Erreur pendant le traitement en masse.');
                        }
                    },
                });
            } catch (_) {
                this.jobProgress = { active: false, token: null, label: '', progress: 0 };
            }
        },

        async refreshAfterJob() {
            if (this.urls.refreshStats && window.GappUI?.HttpClient) {
                this.loading = true;
                try {
                    const res = await window.GappUI.HttpClient.post(this.urls.refreshStats, this.filters);
                    if (res?.snapshot) {
                        this.snapshot = res.snapshot;
                        this.isStale = false;
                        this.ensureVisibleTab();
                    }
                    if (window.GappUI?.Notifier) {
                        window.GappUI.Notifier.success('Traitement terminé — console actualisée.');
                    }
                    return;
                } catch (_) {
                    // Fallback sur fetchSnapshot
                } finally {
                    this.loading = false;
                }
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
                    this.ensureVisibleTab();
                }
            } finally {
                this.loading = false;
            }
        },

        async forceRefresh() {
            if (!this.urls.refreshStats || !window.GappUI?.HttpClient) return;
            this.loading = true;
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.refreshStats, this.filters);
                if (res?.snapshot) {
                    this.snapshot = res.snapshot;
                    this.isStale = false;
                    this.ensureVisibleTab();
                }
                if (res?.message && window.GappUI?.Notifier) window.GappUI.Notifier.success(res.message);
            } finally {
                this.loading = false;
            }
        },

        async postAction(url, payload = {}, actionKey = null) {
            if (!url || !window.GappUI?.HttpClient) return;
            const key = actionKey || (url + '|' + JSON.stringify(payload || {}));
            if (this.isActionBusy(key)) return;
            this.openDropdownId = null;
            this.setActionBusy(key, true);
            try {
                const res = await window.GappUI.HttpClient.post(url, payload);
                if (res?.message && window.GappUI?.Notifier) window.GappUI.Notifier.success(res.message);
                await this.fetchSnapshot();
            } catch (e) {
                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || "Erreur lors de l'action.");
            } finally {
                this.setActionBusy(key, false);
            }
        },

        async confirmCloseSeance(row) {
            if (!window.confirm("Clôturer la saisie d'absence pour la séance " + row.code_seance + ' ?')) return;
            await this.postAction(row.actions.cloturer_url, {}, 'abs-close-' + row.id);
        },

        openTaskDiscussion(student, task) {
            const rtId = task?.actions?.realisation_tache_id || task?.realisation_tache_id;
            if (!rtId) return;
            window.dispatchEvent(new CustomEvent('gapp:open-discussions', {
                detail: {
                    channel: 'console-discussions',
                    context_type: task.actions?.discussable_type || 'Modules\\PkgRealisationTache\\Models\\RealisationTache',
                    context_id: rtId,
                    discussable_type: task.actions?.discussable_type || 'Modules\\PkgRealisationTache\\Models\\RealisationTache',
                    discussable_id: rtId,
                    title: (student?.apprenant_nom || 'Apprenant') + ' — ' + (task.tache_titre || ''),
                },
            }));
        },

        // Modales CRUD V3 natives empilables (zéro iframe)
        openRealisationTachesModal(title, scope = {}, fullUrl = '') {
            this.crudModalFullUrls.realisationTache = fullUrl || '';
            window.Alpine?.store('activeUi')?.openModal('console-crud-realisation-tache', {
                title: title || 'Réalisations Tâches',
            });
            window.dispatchEvent(new CustomEvent('gapp:filters-changed', {
                detail: {
                    channel: 'console.realisationTache',
                    filters: scope || {},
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

        openSuiviAccompagnementsModal(fullUrl = '', scope = {}, title = '') {
            this.crudModalFullUrls.suiviAccompagnement = fullUrl || '';
            window.Alpine?.store('activeUi')?.openModal('console-crud-suivi-accompagnement', {
                title: title || "Suivis d'accompagnement",
            });
            window.dispatchEvent(new CustomEvent('gapp:scope-changed', {
                detail: {
                    channel: 'console.suiviAccompagnement',
                    scope: scope || {},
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
     class="space-y-2.5"
     x-data="consolePilotageApp(JSON.parse(document.getElementById('console-pilotage-config').textContent))"
     @click.window="openDropdownId = null"
     @keydown.escape.window="clearSelectedStudent()"
     @gapp:console-mutated.window="fetchSnapshot()"
     @gapp:saved.window="handleGappSaved($event)"
     @gapp:job-progress.window="handleJobProgress($event)"
     @pkgabsences:presence-updated.window="fetchSnapshot()">

    {{-- BARRE 1 : Contexte ActiveUI + Pilotage Global (ultra-compacte) --}}
    <div class="aui-card flex flex-wrap items-center justify-between gap-2 px-3 py-2">
        <div class="flex flex-wrap items-center gap-2">
            {{-- Filière (ActiveUI Select filtrable) --}}
            <div x-show="filterOptions.canFilterFiliere && (filterOptions.filieres || []).length > 0"
                 @if(!$showInitialFiliere) style="display: none;" @endif
                 class="w-40 sm:w-44">
                <x-ui.select
                    id="console-filter-filiere"
                    size="sm"
                    :options="$initialFiliereOptions"
                    :value="$initialFilters['filiere_id'] ?? ''"
                    :placeholder="__('Toutes filières')"
                    :search-placeholder="__('Filtrer filière...')"
                    x-effect="setOptions(selectOptionsFrom(filterOptions.filieres)); setValue(filters.filiere_id)"
                    @aui-select-change="onContextFilterChange('filiere', $event.detail.value)"
                />
            </div>

            {{-- Groupe / Cohorte (ActiveUI Select filtrable) --}}
            <div x-show="filterOptions.canFilterGroupe && (filterOptions.groupes || []).length > 0"
                 @if(!$showInitialGroupe) style="display: none;" @endif
                 class="w-40 sm:w-44">
                <x-ui.select
                    id="console-filter-groupe"
                    size="sm"
                    :options="$initialGroupeOptions"
                    :value="$initialFilters['groupe_id'] ?? ''"
                    :placeholder="__('Tous groupes')"
                    :search-placeholder="__('Filtrer groupe...')"
                    x-effect="setOptions(selectOptionsFrom(filterOptions.groupes)); setValue(filters.groupe_id)"
                    @aui-select-change="onContextFilterChange('groupe', $event.detail.value)"
                />
            </div>

            {{-- Projet / Session (ActiveUI Select filtrable) --}}
            <div x-show="filterOptions.canFilterProjet && (filterOptions.projets || []).length > 0"
                 @if(!$showInitialProjet) style="display: none;" @endif
                 class="w-48 sm:w-56">
                <x-ui.select
                    id="console-filter-projet"
                    size="sm"
                    :options="$initialProjetOptions"
                    :value="$initialFilters['projet_id'] ?? ''"
                    :placeholder="__('Tous projets')"
                    :search-placeholder="__('Filtrer projet...')"
                    x-effect="setOptions(selectOptionsFrom(filterOptions.projets)); setValue(filters.projet_id)"
                    @aui-select-change="onContextFilterChange('projet', $event.detail.value)"
                />
            </div>

            {{-- Boutons icônes compacts Fixer / Supprimer filtre avec infobulles ActiveUI --}}
            <template x-if="hasActiveContextFilters()">
                <div class="inline-flex items-center gap-1">
                    <button type="button"
                            @click="togglePinContextFilters()"
                            class="aui-btn aui-btn-icon-sm aui-tooltip"
                            :class="isFilterPinned ? 'aui-btn-soft' : 'aui-btn-secondary'"
                            :data-aui-tooltip="isFilterPinned ? '{{ __('Filtre fixé (cliquer pour détacher)') }}' : '{{ __('Fixer le filtre') }}'"
                            :aria-label="isFilterPinned ? '{{ __('Filtre fixé') }}' : '{{ __('Fixer le filtre') }}'">
                        <i class="fas fa-thumbtack text-[11px]"></i>
                    </button>

                    <button type="button"
                            @click="resetContextFilters()"
                            class="aui-btn aui-btn-warning-soft aui-btn-icon-sm aui-tooltip"
                            data-aui-tooltip="{{ __('Supprimer filtre') }}"
                            aria-label="{{ __('Supprimer filtre') }}">
                        <i class="fas fa-times text-[11px]"></i>
                    </button>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <span x-show="jobProgress.active"
                  x-cloak
                  id="console-job-progress-pill"
                  class="aui-badge aui-badge-brand aui-tabular"
                  role="status"
                  aria-live="polite">
                <i class="fas fa-cogs fa-spin text-[10px]"></i>
                <span x-text="jobProgress.label || '{{ __('Traitement en cours...') }}'"></span>
                <span x-text="jobProgress.progress + '%'"></span>
            </span>

            <button type="button"
                    class="aui-btn aui-btn-sm aui-tooltip {{ !empty($initialUiPrefs['urgences_only']) ? 'aui-btn-danger-soft font-semibold' : 'aui-btn-secondary' }}"
                    :class="urgencyOnly ? 'aui-btn-danger-soft font-semibold' : 'aui-btn-secondary'"
                    data-aui-tooltip="{{ __('Afficher uniquement les urgences') }}"
                    @click="toggleUrgencyOnly()">
                <i class="fas fa-bolt"></i>
                <span>{{ __('Urgences') }}</span>
                <span class="aui-badge aui-tabular {{ $ssrUrgencies > 0 ? 'aui-badge-danger' : 'aui-badge-neutral' }}"
                      :class="totalUrgenciesCount() > 0 ? 'aui-badge-danger' : 'aui-badge-neutral'"
                      x-text="totalUrgenciesCount()">{{ $ssrUrgencies }}</span>
            </button>

            <button type="button"
                    @click="toggleLiveSync()"
                    class="aui-tooltip inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-[11px] aui-tabular transition"
                    style="background-color: var(--aui-status-success-soft); border-color: var(--aui-status-success-border); color: var(--aui-status-success-text);"
                    :style="liveSyncEnabled
                        ? { backgroundColor: 'var(--aui-status-success-soft)', borderColor: 'var(--aui-status-success-border)', color: 'var(--aui-status-success-text)' }
                        : { backgroundColor: 'var(--aui-surface-subtle)', borderColor: 'var(--aui-border)', color: 'var(--aui-text-muted)' }"
                    :data-aui-tooltip="liveSyncEnabled ? '{{ __('Synchronisation en direct active (cliquer pour mettre en pause)') }}' : '{{ __('Synchronisation en pause (cliquer pour reprendre)') }}'">
                <span class="h-2 w-2 rounded-full animate-pulse"
                      :class="{ 'animate-pulse': liveSyncEnabled }"
                      style="background-color: var(--aui-status-success);"
                      :style="{ backgroundColor: liveSyncEnabled ? 'var(--aui-status-success)' : 'var(--aui-status-neutral)' }"></span>
                <span class="hidden sm:inline font-medium" x-text="liveSyncEnabled ? '{{ __('En direct') }}' : '{{ __('Pause') }}'">{{ __('En direct') }}</span>
                <strong x-text="snapshot.updated_time || '--:--'">{{ $snapshot['updated_time'] ?? '--:--' }}</strong>
            </button>

            <button type="button"
                    :disabled="loading"
                    @click="forceRefresh()"
                    class="aui-btn aui-btn-sm aui-btn-secondary aui-btn-icon-sm aui-tooltip"
                    :class="isStale ? 'aui-btn-warning-soft font-semibold' : 'aui-btn-secondary aui-btn-icon-sm'"
                    :data-aui-tooltip="isStale ? '{{ __('Nouvelles données disponibles — Mettre à jour') }}' : '{{ __('Actualiser les données') }}'">
                <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }"></i>
                <span x-show="isStale" x-cloak>{{ __('Mettre à jour') }}</span>
            </button>
        </div>
    </div>

    {{-- BANDEAU DE SUIVI DES TRAITEMENTS ASYNCHRONES (ex. Modification en masse) --}}
    <div id="console-job-progress-banner"
         x-show="jobProgress.active"
         x-cloak
         role="status"
         aria-live="polite"
         class="rounded-lg border px-3.5 py-2.5 text-xs"
         style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-soft-border); color: var(--aui-brand-soft-text);">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <i class="fas fa-cogs fa-spin shrink-0 text-sm"></i>
                <div class="min-w-0">
                    <strong class="font-semibold" x-text="jobProgress.label || '{{ __('Traitement en cours...') }}'"></strong>
                    <span class="ml-1.5 opacity-85">{{ __('— Les modifications apparaîtront automatiquement à la fin du traitement.') }}</span>
                </div>
            </div>
            <span class="aui-badge aui-badge-brand aui-tabular shrink-0 font-semibold"
                  x-text="jobProgress.progress + '%'"></span>
        </div>
        <div class="aui-progress mt-2">
            <div class="aui-progress-bar transition-all duration-300"
                 :style="{ width: Math.max(6, Number(jobProgress.progress || 0)) + '%' }"></div>
        </div>
    </div>

    {{-- CORPS : ZONE 2 (100 % pleine largeur lg:col-span-12 dès 0 ms, passe à 8/12 uniquement au clic sur un apprenant) + ZONE 3 --}}
    <div class="grid grid-cols-1 gap-2.5 lg:grid-cols-12 lg:items-start">

        {{-- ZONE 2 : Espace Classe & Poste Central (scroll unique de la page, zéro overflow interne) --}}
        <section class="aui-card flex flex-col overflow-visible lg:col-span-12"
                 :class="{ 'lg:col-span-8': isRightPanelVisible(), 'lg:col-span-12': !isRightPanelVisible() }">

            {{-- BARRE 2 : Seule barre sticky au scroll de la page (Onglets à gauche | Recherche à droite, zéro scroll interne) --}}
            <div class="sticky top-14 flex flex-wrap items-stretch overflow-visible justify-between gap-2 rounded-t-lg border-b px-3"
                 style="z-index: calc(var(--aui-z-sticky) + 2); border-color: var(--aui-border); background-color: var(--aui-surface);">
                <div class="flex flex-wrap items-stretch" role="tablist">
                <button type="button"
                        role="tab"
                        class="aui-console-tab aui-tooltip aui-tooltip-start is-active"
                        :class="{ 'is-active': activeTab === 'activite' }"
                        :aria-selected="activeTab === 'activite'"
                        data-aui-tooltip="{{ __('Ma Classe') }}"
                        @click="setActiveTab('activite')">
                    <i class="fas fa-users text-xs"></i>
                    <span>{{ __('Ma Classe') }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular"
                          :class="tabBadgeClassActivite()"
                          x-text="tabCountActivite()">{{ $ssrEnTravail }}/{{ $ssrPresents }}</span>
                </button>

                {{-- Masqué automatiquement quand 0 demande d'aide --}}
                <button type="button"
                        role="tab"
                        x-show="tabCountAide() > 0"
                        @if($ssrAideCount === 0) style="display: none;" @endif
                        class="aui-console-tab aui-tooltip"
                        :class="{ 'is-active': activeTab === 'aide' }"
                        :aria-selected="activeTab === 'aide'"
                        data-aui-tooltip="{{ __("Besoin d'aide") }}"
                        @click="setActiveTab('aide')">
                    <i class="fas fa-hand-paper text-xs" style="color: var(--aui-status-danger);"></i>
                    <span x-show="!isRightPanelVisible()">{{ __("Besoin d'aide") }}</span>
                    <span class="aui-badge aui-badge-danger aui-tabular"
                          x-text="tabCountAide()">{{ $ssrAideCount }}</span>
                </button>

                <button type="button"
                        role="tab"
                        class="aui-console-tab aui-tooltip"
                        :class="{ 'is-active': activeTab === 'encadrement' }"
                        :aria-selected="activeTab === 'encadrement'"
                        @click="setActiveTab('encadrement')"
                        data-aui-tooltip="{{ __('En tutorat — Apprenants en cours ou en révision nécessaire') }}">
                    <i class="fas fa-chalkboard-teacher text-xs"></i>
                    <span>{{ __('En tutorat') }}</span>
                    <span class="aui-badge aui-tabular {{ $ssrEncCount > 0 ? 'aui-badge-amber' : 'aui-badge-neutral' }}"
                          :class="tabBadgeClassEncadrement()"
                          x-text="tabCountEncadrement()">{{ $ssrEncCount }}</span>
                </button>

                <button type="button"
                        role="tab"
                        class="aui-console-tab aui-tooltip"
                        :class="{ 'is-active': activeTab === 'validation' }"
                        :aria-selected="activeTab === 'validation'"
                        data-aui-tooltip="Validation"
                        @click="setActiveTab('validation')">
                    <i class="fas fa-check-double text-xs"></i>
                    <span x-show="!isRightPanelVisible()">Validation</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular"
                          :class="tabBadgeClassValidation()"
                          x-text="tabCountValidation()">{{ $ssrValCount }}</span>
                </button>

                {{-- Onglet Absences toujours visible juste après Validation --}}
                <button type="button"
                        role="tab"
                        class="aui-console-tab aui-tooltip"
                        :class="{ 'is-active': activeTab === 'assiduite' }"
                        :aria-selected="activeTab === 'assiduite'"
                        data-aui-tooltip="{{ __('Absences') }}"
                        @click="setActiveTab('assiduite')">
                    <i class="fas fa-user-clock text-xs" style="color: var(--aui-status-amber);"></i>
                    <span x-show="!isRightPanelVisible()">{{ __('Absences') }}</span>
                    <span class="aui-badge aui-tabular {{ $ssrAssiduiteSeances > 0 ? 'aui-badge-amber' : 'aui-badge-neutral' }}"
                          :class="assiduiteTabBadgeClass()"
                          x-text="assiduiteAbsentsCount() > 0 ? (assiduiteAbsentsCount() + ' abs.') : tabCountAssiduiteSeances()">{{ $ssrAssiduiteSeances }}</span>
                </button>
                </div>

                {{-- Grouper (Ma Classe & Encadrement) + Recherche instantanée à droite de la barre sticky --}}
                <div class="ml-auto flex items-center gap-1.5 py-1">
                    <div class="w-36" x-show="activeTab === 'activite' && !isRightPanelVisible()">
                        <x-ui.select
                            id="console-group-by"
                            size="sm"
                            :clearable="false"
                            :options="$groupByOptions"
                            :value="$initialUiPrefs['activite_group_by'] ?? 'tutoriel'"
                            :placeholder="__('Grouper par...')"
                            :search-placeholder="__('Critère...')"
                            x-effect="setValue(activiteGroupBy)"
                            @aui-select-change="setActiviteGroupBy($event.detail.value)"
                        />
                    </div>
                    <div class="w-36" x-show="activeTab === 'encadrement' && !isRightPanelVisible()" x-cloak>
                        <x-ui.select
                            id="console-encadrement-group-by"
                            size="sm"
                            :clearable="false"
                            :options="$encadrementGroupByOptions"
                            :value="$initialUiPrefs['encadrement_group_by'] ?? 'etat'"
                            :placeholder="__('Grouper par...')"
                            :search-placeholder="__('Critère...')"
                            x-effect="setValue(encadrementGroupBy)"
                            @aui-select-change="setEncadrementGroupBy($event.detail.value)"
                        />
                    </div>
                    <div class="relative">
                        <i class="fas fa-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[10px]"
                           style="color: var(--aui-text-muted);"></i>
                        <input type="search"
                               x-model="search"
                               class="aui-input aui-input-sm pl-7"
                               :class="isRightPanelVisible() ? 'w-32 sm:w-40' : 'w-36 sm:w-44'"
                               placeholder="{{ __('Rechercher...') }}">
                    </div>
                </div>
            </div>

            {{-- BARRE D'OUTILS CONTEXTUELLE COMPACTE (Filtres à gauche | Éditer, Cadres/Liste à droite) --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3 py-1.5 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">

                {{-- Zone gauche : sous-filtres de l'onglet actif --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    {{-- Pilules Ma Classe --}}
                    <div x-show="activeTab === 'activite'" class="flex flex-wrap items-center gap-1">
                        <button type="button" class="aui-stat-pill" :class="{ 'is-active': activiteFilter === 'all' }" @click="activiteFilter = 'all'">
                            <span>{{ __('Tous') }}</span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + activiteFilterCounts().all + ')'"></span>
                        </button>
                        <button type="button"
                                x-show="activiteFilterCounts().aide > 0"
                                x-cloak
                                class="aui-stat-pill"
                                :class="{ 'is-active': activiteFilter === 'aide' }"
                                @click="activiteFilter = 'aide'">
                            <i class="fas fa-hand-paper text-[10px]" style="color: var(--aui-status-danger);"></i>
                            <span>{{ __("Besoin d'aide") }}</span>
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

                    {{-- Pilules Validation --}}
                    <div x-show="activeTab === 'validation'" x-cloak class="flex flex-wrap items-center gap-1">
                        @foreach([
                            ['all', 'Toutes'],
                            ['live_coding', 'Live Coding'],
                            ['standard', 'Tâche normale'],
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

                    {{-- Outil Historique pour Besoin d'aide --}}
                    <div x-show="activeTab === 'aide'" x-cloak class="flex items-center gap-2">
                        <span style="color: var(--aui-text-muted);"
                              x-text="filteredAide().length + ' demande' + (filteredAide().length > 1 ? 's' : '') + ' en attente'"></span>
                        <template x-if="snapshot.aide?.historique_modal_url">
                            <button type="button"
                                    class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                    data-aui-tooltip="{{ __('Consulter l\'historique des accompagnements') }}"
                                    @click="openSuiviAccompagnementsModal(snapshot.aide.historique_full_url)">
                                <i class="fas fa-history"></i>
                                <span>{{ __('Historique') }}</span>
                            </button>
                        </template>
                    </div>

                    {{-- Indicateur mode Urgences actif --}}
                    <div x-show="urgencyOnly"
                         x-cloak
                         class="inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-[11px] font-semibold"
                         style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                        <i class="fas fa-bolt text-[10px]"></i>
                        <span>{{ __('Urgences actives') }}</span>
                        <button type="button" class="underline hover:opacity-80" @click="toggleUrgencyOnly()">{{ __('Tout afficher') }}</button>
                    </div>
                </div>

                {{-- Zone droite : Éditer (N) et Cadres/Liste --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    {{-- Action groupée sur la liste filtrée/affichée (modale native Gapp V3 Bulk Edit + Discussion) --}}
                    <button type="button"
                            x-show="canBulkEdit && activeTab !== 'assiduite' && visibleBulkTargets().ids.length > 0"
                            x-cloak
                            class="aui-btn aui-btn-soft aui-btn-xs aui-tooltip"
                            :data-aui-tooltip="'Éditer ou discuter avec les ' + visibleBulkTargets().ids.length + ' tâche(s) affichée(s)'"
                            @click="openBulkEditForVisibleList()">
                        <i class="fas fa-pen text-[10px]"></i>
                        <span>{{ __('Éditer') }}</span>
                        <span class="aui-badge aui-badge-brand aui-tabular" x-text="visibleBulkTargets().ids.length"></span>
                    </button>

                    {{-- Sélecteur Cadres / Liste présent sur TOUS les onglets (masqué quand le panneau droit est ouvert) --}}
                    <div class="aui-segmented"
                         x-show="!isRightPanelVisible()"
                         role="group"
                         aria-label="{{ __('Mode d\'affichage') }}">
                        <button type="button"
                                class="aui-segmented-btn aui-tooltip"
                                :class="{ 'is-active': currentTabView() === 'classe' }"
                                @click="setCurrentTabView('classe')"
                                data-aui-tooltip="{{ __('Affichage en cadres') }}">
                            <i class="fas fa-th-large"></i>
                            <span class="hidden sm:inline">{{ __('Cadres') }}</span>
                        </button>
                        <button type="button"
                                class="aui-segmented-btn aui-tooltip"
                                :class="{ 'is-active': currentTabView() === 'table' }"
                                @click="setCurrentTabView('table')"
                                data-aui-tooltip="{{ __('Affichage en liste') }}">
                            <i class="fas fa-list"></i>
                            <span class="hidden sm:inline">{{ __('Liste') }}</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- CORPS DE L'ONGLET ACTIF (scroll unique de la page + skeleton plein écran avant hydratation Alpine) --}}
            <div class="min-h-[24rem] p-3">

                {{-- Skeleton ActiveUI plein écran affiché uniquement durant le chargement initial avant init() Alpine --}}
                <div id="console-boot-skeleton" x-show="!alpineReady" class="space-y-3.5 animate-pulse" aria-hidden="true">
                    <div class="flex items-center justify-between rounded-lg border px-3 py-2"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <div class="flex items-center gap-2">
                            <div class="h-5 w-20 rounded-full" style="background-color: var(--aui-border);"></div>
                            <div class="h-4 w-48 rounded" style="background-color: var(--aui-border);"></div>
                        </div>
                        <div class="h-5 w-24 rounded-full" style="background-color: var(--aui-border);"></div>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        @for ($sk = 0; $sk < 8; $sk++)
                            <div class="rounded-lg border p-3 space-y-2.5"
                                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-9 w-9 shrink-0 rounded-full" style="background-color: var(--aui-surface-subtle);"></div>
                                    <div class="flex-1 space-y-1.5">
                                        <div class="h-3.5 w-2/3 rounded" style="background-color: var(--aui-border);"></div>
                                        <div class="h-3 w-1/3 rounded" style="background-color: var(--aui-surface-subtle);"></div>
                                    </div>
                                </div>
                                <div class="h-6 w-full rounded-md" style="background-color: var(--aui-surface-subtle);"></div>
                                <div class="flex items-center justify-between">
                                    <div class="h-4 w-16 rounded-full" style="background-color: var(--aui-surface-subtle);"></div>
                                    <div class="h-5 w-14 rounded" style="background-color: var(--aui-surface-subtle);"></div>
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>

                {{-- Contenu hydraté Alpine (zéro flash vide ni entête de table orphelin avant init()) --}}
                <div x-show="alpineReady" x-cloak>

                {{-- ================================================================ --}}
                {{-- ONGLET 1 : MA CLASSE (Cadres / Liste groupés par critère choisi) --}}
                {{-- ================================================================ --}}
                <div x-show="activeTab === 'activite'" class="space-y-3">
                    <template x-if="filteredActivite().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucun apprenant sur ce filtre.') }}
                        </div>
                    </template>

                    {{-- VUE CADRES --}}
                    <div x-show="currentTabView() === 'classe' && groupedActivite().length > 0" class="space-y-3.5">
                        <template x-for="group in groupedActivite()" :key="'grp-c-' + group.key">
                            <div class="space-y-2">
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
                                        <template x-if="canBulkEdit && bulkTargetsFromRows(group.rows).ids.length > 0">
                                            <button type="button"
                                                    class="aui-btn aui-btn-soft aui-btn-xs aui-tooltip"
                                                    :data-aui-tooltip="'Éditer ou discuter avec ce groupe (' + bulkTargetsFromRows(group.rows).ids.length + ')'"
                                                    @click="openBulkEditForVisibleList(group.rows)">
                                                <i class="fas fa-pen"></i>
                                                <span x-text="'Éditer (' + bulkTargetsFromRows(group.rows).ids.length + ')'"></span>
                                            </button>
                                        </template>
                                        <template x-if="group.tutoUrl">
                                            <a :href="group.tutoUrl"
                                               target="_blank"
                                               rel="noopener"
                                               class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                               data-aui-tooltip="{{ __('Ouvrir le support du tutoriel') }}">
                                                <i class="fas fa-book-open"></i>{{ __('Tuto') }}
                                            </a>
                                        </template>
                                        <template x-if="group.classFullUrl">
                                            <button type="button"
                                                    class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                                    data-aui-tooltip="{{ __('Voir toutes les réalisations de cette tâche') }}"
                                                    @click="openRealisationTachesModal(group.label + ' — Classe', group.classScope || {}, group.classFullUrl)">
                                                <i class="fas fa-users"></i>{{ __('Classe') }}
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <div :class="cardsGridClass()">
                                    <template x-for="row in group.rows" :key="'seat-' + group.key + '-' + row.id">
                                        <article class="aui-seat cursor-pointer text-xs"
                                                 :class="[seatCardClass(row), isStudentSelected(row) ? 'aui-seat--selected' : '']"
                                                 @click="selectStudent(row)"
                                                 @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                            <div class="flex items-center gap-2.5">
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                    <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)">
                                                        <i :class="activityDotIcon(row)"></i>
                                                    </span>
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-avatar-hand-badge">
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
                                                            <span class="aui-badge aui-badge-danger aui-tabular">
                                                                <i class="fas fa-hand-paper text-[9px]"></i>
                                                                <span x-text="Number(row.aide_count || 1) > 1 ? (row.aide_count + ' aides') : 'Aide'"></span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>

                                            <template x-if="row.statut_code !== 'ABSENT'">
                                                <div class="space-y-1.5 pt-0.5">
                                                    <template x-for="ct in (row.card_tasks || [])" :key="'ct-' + row.id + '-' + ct.key">
                                                        <div class="aui-seat-task">
                                                            <template x-if="ct.is_aide">
                                                                <span class="aui-badge aui-badge-danger mr-1 align-middle text-[10px]">{{ __('Aide') }}</span>
                                                            </template>
                                                            <template x-if="!ct.is_aide && ct.is_multiple">
                                                                <span class="aui-badge aui-badge-amber mr-1 align-middle text-[10px]">{{ __('Doublon') }}</span>
                                                            </template>
                                                            <template x-if="!ct.is_aide && !ct.is_multiple && ct.is_en_cours && (row.card_tasks.length > 1 || ct.is_encadrement)">
                                                                <span class="aui-badge aui-badge-success mr-1 align-middle text-[10px]">{{ __('En cours') }}</span>
                                                            </template>
                                                            <template x-if="ct.is_encadrement">
                                                                <span class="aui-badge aui-badge-brand mr-1 align-middle text-[10px]" x-text="ct.is_presenter ? 'Live Coding' : 'En tutorat'"></span>
                                                            </template>
                                                            <template x-if="ct.is_validation">
                                                                <span class="aui-badge mr-1 align-middle text-[10px]" :class="ct.is_over_48h ? 'aui-badge-danger' : 'aui-badge-info'">{{ __('À valider') }}</span>
                                                            </template>
                                                            <template x-if="ct.tache_ordre !== null && ct.tache_ordre !== undefined">
                                                                <span class="aui-tabular mr-1 font-semibold" style="color: var(--aui-brand);" x-text="'#' + ct.tache_ordre"></span>
                                                            </template>
                                                            <span x-text="ct.tache_titre"></span>
                                                            <template x-if="showProjectOnTasks() && cleanProjectLabel(ct.projet_titre || row.projet_titre)">
                                                                <div class="mt-0.5 text-[11px] font-normal" style="color: var(--aui-text-muted);">
                                                                    <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                                                    <span x-text="cleanProjectLabel(ct.projet_titre || row.projet_titre)"></span>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <template x-if="(row.card_tasks || []).length === 0">
                                                        <div class="aui-seat-task" style="color: var(--aui-text-muted);">
                                                            <div x-text="row.tache_titre ? formatTaskLabel(row.tache_ordre, row.tache_titre) : (row.aide_tache_titre || (row.sans_tache_label ? ('Sans tâche · ' + row.sans_tache_label) : '—'))"></div>
                                                            <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                                                <div class="mt-0.5 text-[11px] font-normal">
                                                                    <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                                                    <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            {{-- Pied de cadre uniforme : État à gauche | Actions + Éditer + Tâches à droite --}}
                                            <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5" @click.stop>
                                                <span class="aui-badge"
                                                      :class="row.is_live_coding_presenter ? 'aui-badge-brand' : toneBadgeClass(row.tone)"
                                                      x-text="statutLabel(row)"></span>

                                                <div class="inline-flex items-center gap-1">
                                                    <template x-if="row.has_raised_hand && row.actions?.marquer_traite_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                                                                :disabled="isActionBusy('mc-traite-' + row.id)"
                                                                @click="postAction(row.actions.marquer_traite_url, {}, 'mc-traite-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('mc-traite-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                            <span x-text="isActionBusy('mc-traite-' + row.id) ? '...' : '{{ __('Traité') }}'"></span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.has_raised_hand && !row.actions?.marquer_traite_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-danger-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Voir les demandes d\'aide à droite') }}"
                                                                @click="selectStudent(row, 'aide')">
                                                            <i class="fas fa-hand-paper"></i>
                                                            <span x-text="Number(row.aide_count || 1) > 1 ? (row.aide_count + ' aides') : '{{ __('Voir aide') }}'"></span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.statut_code === 'MULTIPLE'">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-warning-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Choisir quelle tâche mettre en pause ou autoriser en parallèle') }}"
                                                                @click="selectStudent(row, 'en_cours')">
                                                            <i class="fas fa-layer-group"></i>
                                                            <span x-text="'Gérer (' + (row.in_progress_count || 2) + ')'"></span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                                @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                            <i class="fas fa-pen"></i>
                                                        </button>
                                                    </template>
                                                    <button type="button"
                                                            class="aui-btn aui-btn-xs aui-tooltip"
                                                            :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                            data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                            @click="selectStudent(row)">
                                                        <i class="fas fa-tasks"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </article>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- VUE LISTE --}}
                    <div class="aui-console-table-wrap" x-show="currentTabView() === 'table' && groupedActivite().length > 0" x-cloak>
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
                                        <td colspan="3" class="py-1.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="aui-badge" :class="group.badgeClass" x-text="group.badge"></span>
                                                    <span class="font-semibold" style="color: var(--aui-text);" x-text="group.label"></span>
                                                    <span class="aui-badge aui-badge-neutral aui-tabular"
                                                          x-text="group.count + ' apprenant' + (group.count > 1 ? 's' : '') + (group.pct !== null ? ' · ' + group.pct + '%' : '')"></span>
                                                </div>
                                                <div class="inline-flex items-center gap-1">
                                                    <template x-if="canBulkEdit && bulkTargetsFromRows(group.rows).ids.length > 0">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-soft aui-btn-xs"
                                                                @click="openBulkEditForVisibleList(group.rows)">
                                                            <i class="fas fa-pen"></i>
                                                            <span x-text="'Éditer (' + bulkTargetsFromRows(group.rows).ids.length + ')'"></span>
                                                        </button>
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
                                    <template x-for="row in group.rows" :key="'row-t-' + group.key + '-' + row.id">
                                        <tr class="cursor-pointer"
                                            :class="[rowToneClass(row), isStudentSelected(row) ? 'ring-1 ring-inset ring-[var(--aui-brand)]' : '']"
                                            @click="selectStudent(row)"
                                            @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                            <td>
                                                <div class="flex items-center gap-2.5">
                                                    <div class="aui-seat-avatar-wrap">
                                                        <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                        <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)">
                                                            <i :class="activityDotIcon(row)"></i>
                                                        </span>
                                                        <template x-if="row.has_raised_hand">
                                                            <span class="aui-avatar-hand-badge">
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
                                                             x-text="row.tache_titre ? formatTaskLabel(row.tache_ordre, row.tache_titre) : (row.aide_tache_titre || (row.sans_tache_label ? ('Sans tâche · ' + row.sans_tache_label) : '—'))"></div>
                                                        <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                                            <div class="text-[10.5px]" style="color: var(--aui-text-muted);">
                                                                <i class="fas fa-folder-open mr-1 text-[9.5px]"></i>
                                                                <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-badge aui-badge-danger aui-tabular">
                                                            <i class="fas fa-hand-paper text-[9px]"></i>
                                                            <span x-text="Number(row.aide_count || 1) > 1 ? (row.aide_count + ' aides') : (row.aide_source || 'Besoin d\'aide')"></span>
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
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                                                                :disabled="isActionBusy('mcl-traite-' + row.id)"
                                                                @click="postAction(row.actions.marquer_traite_url, {}, 'mcl-traite-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('mcl-traite-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                            <span>{{ __('Traité') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.has_raised_hand && !row.actions?.marquer_traite_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                                                @click="selectStudent(row, 'aide')">
                                                            <i class="fas fa-hand-paper"></i>
                                                            <span x-text="Number(row.aide_count || 1) > 1 ? (row.aide_count + ' aides') : '{{ __('Voir aide') }}'"></span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.statut_code === 'MULTIPLE'">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-warning-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Choisir quelle tâche mettre en pause ou autoriser en parallèle') }}"
                                                                @click="selectStudent(row, 'en_cours')">
                                                            <i class="fas fa-layer-group"></i>
                                                            <span x-text="'Gérer (' + (row.in_progress_count || 2) + ')'"></span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                                @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                            <i class="fas fa-pen"></i>
                                                        </button>
                                                    </template>
                                                    <button type="button"
                                                            class="aui-btn aui-btn-xs aui-tooltip"
                                                            :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                            data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                            @click="selectStudent(row)">
                                                        <i class="fas fa-tasks"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </template>
                        </table>
                    </div>
                </div>

                {{-- ================================================================ --}}
                {{-- ONGLET 2 : BESOIN D'AIDE (auto-masqué si 0 ; Cadres + Liste)     --}}
                {{-- ================================================================ --}}
                <div x-show="activeTab === 'aide'" x-cloak class="space-y-2.5">
                    {{-- VUE CADRES (anatomie uniforme avec Ma Classe) --}}
                    <div x-show="currentTabView() === 'classe' && filteredAide().length > 0" :class="cardsGridClass()">
                        <template x-for="row in filteredAide()" :key="'aide-card-' + row.id">
                            <article class="aui-seat aui-seat--raised cursor-pointer text-xs"
                                     :class="isStudentSelected(row) ? 'aui-seat--selected' : ''"
                                     @click="selectStudent(row, 'aide')"
                                     @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                <div class="flex items-center gap-2.5">
                                    <div class="aui-seat-avatar-wrap">
                                        <div class="aui-seat-avatar aui-seat-avatar--danger" x-text="row.avatar_initials || 'AP'"></div>
                                        <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)">
                                            <i :class="activityDotIcon(row)"></i>
                                        </span>
                                        <span class="aui-avatar-hand-badge">
                                            <i class="fas fa-hand-paper"></i>
                                        </span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate font-semibold" style="color: var(--aui-text);" x-text="row.apprenant_nom"></div>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                            <template x-if="row.parcours_code">
                                                <span :class="parcoursBadgeClass(row.parcours_code)" x-text="'Parcours-' + row.parcours_code"></span>
                                            </template>
                                            <template x-if="Number(row.aide_count || 1) > 1">
                                                <span class="aui-badge aui-badge-amber aui-tabular"
                                                      x-text="'+' + (row.aide_count - 1) + ' autre(s)'"></span>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <div class="aui-seat-task">
                                    <template x-if="row.tache_ordre !== null && row.tache_ordre !== undefined">
                                        <span class="aui-tabular mr-1 font-semibold" style="color: var(--aui-brand);" x-text="'#' + row.tache_ordre"></span>
                                    </template>
                                    <span x-text="row.tache_titre"></span>
                                    <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                        <div class="mt-0.5 text-[11px] font-normal" style="color: var(--aui-text-muted);">
                                            <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                            <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                        </div>
                                    </template>
                                </div>

                                {{-- Pied de cadre uniforme : État à gauche | Actions + Éditer + Tâches à droite --}}
                                <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5" @click.stop>
                                    <span class="aui-badge aui-badge-danger">
                                        <i class="fas fa-hand-paper text-[9px]"></i>
                                        <span x-text="row.source || 'Besoin d\'aide'"></span>
                                    </span>

                                    <div class="inline-flex items-center gap-1">
                                        <template x-if="row.actions?.marquer_traite_url">
                                            <button type="button"
                                                    class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                                    data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                                                    :disabled="isActionBusy('aide-c-traite-' + row.id)"
                                                    @click="postAction(row.actions.marquer_traite_url, {}, 'aide-c-traite-' + row.id)">
                                                <i class="fas" :class="isActionBusy('aide-c-traite-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                <span x-text="isActionBusy('aide-c-traite-' + row.id) ? '...' : '{{ __('Traité') }}'"></span>
                                            </button>
                                        </template>
                                        <template x-if="row.actions?.en_cours_url">
                                            <button type="button"
                                                    class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                                    data-aui-tooltip="{{ __('Mettre la tâche en cours') }}"
                                                    :disabled="isActionBusy('aide-c-enc-' + row.id)"
                                                    @click="postAction(row.actions.en_cours_url, {}, 'aide-c-enc-' + row.id)">
                                                <i class="fas" :class="isActionBusy('aide-c-enc-' + row.id) ? 'fa-spinner fa-spin' : 'fa-play'"></i>
                                                <span>{{ __('En cours') }}</span>
                                            </button>
                                        </template>
                                        <template x-if="row.actions?.suivis_full_url">
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                    data-aui-tooltip="{{ __('Consulter les accompagnements') }}"
                                                    @click="openSuiviAccompagnementsModal(row.actions.suivis_full_url, row.actions.suivis_scope || {}, row.apprenant_nom + ' — Accompagnements')">
                                                <i class="fas fa-history"></i>
                                            </button>
                                        </template>
                                        <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                    data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                    @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        </template>
                                        <button type="button"
                                                class="aui-btn aui-btn-xs aui-tooltip"
                                                :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                @click="selectStudent(row, 'aide')">
                                            <i class="fas fa-tasks"></i>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- VUE LISTE --}}
                    <div class="aui-console-table-wrap" x-show="currentTabView() === 'table' && filteredAide().length > 0" x-cloak>
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Tâche bloquée') }}</th>
                                    <th>{{ __('Situation') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredAide()" :key="'aide-l-' + row.id">
                                    <tr class="aui-table-row-danger cursor-pointer"
                                        :class="{ 'ring-1 ring-inset ring-[var(--aui-brand)]': isStudentSelected(row) }"
                                        @click="selectStudent(row, 'aide')"
                                        @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                        <td>
                                            <div class="flex items-center gap-2.5">
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar aui-seat-avatar--danger" x-text="row.avatar_initials || 'AP'"></div>
                                                    <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)">
                                                        <i :class="activityDotIcon(row)"></i>
                                                    </span>
                                                    <span class="aui-avatar-hand-badge">
                                                        <i class="fas fa-hand-paper"></i>
                                                    </span>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="font-semibold" x-text="row.apprenant_nom"></div>
                                                    <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="formatTaskLabel(row.tache_ordre, row.tache_titre)"></div>
                                                <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                                    <div class="text-[10.5px]" style="color: var(--aui-text-muted);">
                                                        <i class="fas fa-folder-open mr-1 text-[9.5px]"></i>
                                                        <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                                    </div>
                                                </template>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1">
                                                <span class="aui-badge aui-badge-danger">
                                                    <i class="fas fa-hand-paper text-[9px]"></i>
                                                    <span x-text="row.source"></span>
                                                </span>
                                                <template x-if="Number(row.aide_count || 1) > 1">
                                                    <span class="aui-badge aui-badge-amber aui-tabular"
                                                          x-text="'+' + (row.aide_count - 1) + ' autre(s)'"></span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="text-right" @click.stop>
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                                <template x-if="row.actions?.marquer_traite_url">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                                            data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                                                            :disabled="isActionBusy('aide-l-traite-' + row.id)"
                                                            @click="postAction(row.actions.marquer_traite_url, {}, 'aide-l-traite-' + row.id)">
                                                        <i class="fas" :class="isActionBusy('aide-l-traite-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                        <span>{{ __('Traité') }}</span>
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.en_cours_url">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                                            data-aui-tooltip="{{ __('Mettre la tâche en cours') }}"
                                                            :disabled="isActionBusy('aide-l-enc-' + row.id)"
                                                            @click="postAction(row.actions.en_cours_url, {}, 'aide-l-enc-' + row.id)">
                                                        <i class="fas" :class="isActionBusy('aide-l-enc-' + row.id) ? 'fa-spinner fa-spin' : 'fa-play'"></i>
                                                        <span>{{ __('En cours') }}</span>
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.suivis_full_url">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                            data-aui-tooltip="{{ __('Consulter les accompagnements') }}"
                                                            @click="openSuiviAccompagnementsModal(row.actions.suivis_full_url, row.actions.suivis_scope || {}, row.apprenant_nom + ' — Accompagnements')">
                                                        <i class="fas fa-history"></i>
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                            data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                            @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                </template>
                                                <button type="button"
                                                        class="aui-btn aui-btn-xs aui-tooltip"
                                                        :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                        data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                        @click="selectStudent(row, 'aide')">
                                                    <i class="fas fa-tasks"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ================================================================ --}}
                {{-- ONGLET 3 : ENCADREMENT (Activité en cours & Live Coding)         --}}
                {{-- ================================================================ --}}
                <div x-show="activeTab === 'encadrement'" x-cloak class="space-y-3">
                    <template x-if="(snapshot.encadrement?.banners || []).length === 0 && filteredEncadrement().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucune activité en encadrement sur ce périmètre.') }}
                        </div>
                    </template>

                    <template x-for="lc in (snapshot.encadrement?.banners || [])" :key="'lc-' + (lc.tache_affectation_id || lc.tache_id)">
                        <div class="space-y-2 rounded-lg border p-3 text-xs"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                    <span :class="parcoursBadgeClass(lc.parcours_code)" x-text="'Parcours-' + lc.parcours_code"></span>
                                    <span x-text="formatTaskLabel(lc.tache_ordre, lc.tache_titre)"></span>
                                    <template x-if="showProjectOnTasks() && cleanProjectLabel(lc.projet_titre)">
                                        <span class="aui-badge aui-badge-neutral font-normal">
                                            <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                            <span x-text="cleanProjectLabel(lc.projet_titre)"></span>
                                        </span>
                                    </template>
                                    <template x-if="lc.consult_class_modal_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                                data-aui-tooltip="{{ __('Voir toutes les réalisations de cette tâche') }}"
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

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                <template x-if="lc.is_running">
                                    <div class="flex w-full flex-wrap items-center justify-between gap-2">
                                        <span class="font-medium">
                                            <i class="fas fa-video mr-1"></i>
                                            <span x-text="'Live Coding actif — Présentateur : ' + (lc.selected_apprenant_nom || 'Apprenant')"></span>
                                        </span>
                                        <template x-if="lc.valider_lc_url">
                                            <button type="button"
                                                    class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                    :disabled="isActionBusy('lc-val-' + (lc.tache_affectation_id || lc.tache_id))"
                                                    @click="postAction(lc.valider_lc_url, {}, 'lc-val-' + (lc.tache_affectation_id || lc.tache_id))">
                                                <i class="fas" :class="isActionBusy('lc-val-' + (lc.tache_affectation_id || lc.tache_id)) ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                                                <span>{{ __('Valider Live Coding') }}</span>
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
                                                    <button type="button"
                                                            class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                                            data-aui-tooltip="{{ __('Enregistrer le seuil de déclenchement') }}"
                                                            :disabled="isActionBusy('lc-seuil-' + lc.tache_affectation_id)"
                                                            @click="postAction(lc.seuil_update_url, { seuil_live_coding: seuilVal }, 'lc-seuil-' + lc.tache_affectation_id)">
                                                        <i class="fas fa-spinner fa-spin" x-show="isActionBusy('lc-seuil-' + lc.tache_affectation_id)" x-cloak></i>
                                                        <span>%</span>
                                                    </button>
                                                    <template x-if="!lc.seuil_atteint && lc.progression_seuil_cible > 0">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                                :disabled="isActionBusy('lc-seuil-go-' + lc.tache_affectation_id)"
                                                                @click="postAction(lc.seuil_update_url, { seuil_live_coding: lc.progression_seuil_cible }, 'lc-seuil-go-' + lc.tache_affectation_id)">
                                                            <i class="fas" :class="isActionBusy('lc-seuil-go-' + lc.tache_affectation_id) ? 'fa-spinner fa-spin' : 'fa-bolt'"></i>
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
                                                            :disabled="!hhmm || isActionBusy('lc-plan-' + lc.tache_affectation_id)"
                                                            @click="postAction(lc.live_coding_action_url, { heure_minute: hhmm }, 'lc-plan-' + lc.tache_affectation_id)">
                                                        <i class="fas" :class="isActionBusy('lc-plan-' + lc.tache_affectation_id) ? 'fa-spinner fa-spin' : 'fa-calendar-check'"></i>
                                                        <span>{{ __('Planifier') }}</span>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>

                                        <template x-if="lc.live_coding_action_url">
                                            <button type="button"
                                                    class="aui-btn aui-btn-primary aui-btn-xs"
                                                    :disabled="isActionBusy('lc-start-' + lc.tache_affectation_id)"
                                                    @click="postAction(lc.live_coding_action_url, { lancer_maintenant: true }, 'lc-start-' + lc.tache_affectation_id)">
                                                <i class="fas" :class="isActionBusy('lc-start-' + lc.tache_affectation_id) ? 'fa-spinner fa-spin' : 'fa-play'"></i>
                                                <span>{{ __('Lancer Live Coding') }}</span>
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- VUE CADRES ENCADREMENT (groupée : état / tutoriel / parcours / groupe) --}}
                    <div x-show="currentTabView() === 'classe' && groupedEncadrement().length > 0" class="space-y-4">
                        <template x-for="group in groupedEncadrement()" :key="'enc-cg-' + group.key">
                            <section class="space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-1.5"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="aui-badge shrink-0" :class="group.badgeClass" x-text="group.badge"></span>
                                        <h3 class="truncate text-xs font-semibold" style="color: var(--aui-text);" x-text="group.label"></h3>
                                        <span class="aui-badge aui-badge-neutral aui-tabular shrink-0"
                                              x-text="group.count + ' apprenant' + (group.count > 1 ? 's' : '') + (group.pct !== null ? (' · ' + group.pct + '%') : '')"></span>
                                    </div>
                                    <template x-if="canBulkEdit && bulkTargetsFromRows(group.rows).ids.length > 0">
                                        <button type="button"
                                                class="aui-btn aui-btn-soft aui-btn-xs aui-tooltip"
                                                :data-aui-tooltip="'Éditer ou discuter avec les ' + bulkTargetsFromRows(group.rows).ids.length + ' tâche(s) de ce groupe'"
                                                @click="openBulkEditForVisibleList(group.rows)">
                                            <i class="fas fa-pen text-[10px]"></i>
                                            <span x-text="'Éditer (' + bulkTargetsFromRows(group.rows).ids.length + ')'"></span>
                                        </button>
                                    </template>
                                </div>

                                <div :class="cardsGridClass()">
                                    <template x-for="row in group.rows" :key="'enc-c-' + group.key + '-' + row.id">
                                        <article class="aui-seat cursor-pointer text-xs"
                                                 :class="[row.is_presenter ? 'aui-seat--presenter' : seatCardClass(row), isStudentSelected(row) ? 'aui-seat--selected' : '']"
                                                 @click="selectStudent(row)"
                                                 @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                            <div class="flex items-center gap-2.5">
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar" :class="row.is_presenter ? 'aui-seat-avatar--brand' : avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                    <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)">
                                                        <i :class="activityDotIcon(row)"></i>
                                                    </span>
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-avatar-hand-badge">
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
                                                        <template x-if="row.is_presenter">
                                                            <span class="aui-badge aui-badge-brand">{{ __('Présentateur') }}</span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="aui-seat-task">
                                                <template x-if="row.tache_ordre !== null && row.tache_ordre !== undefined">
                                                    <span class="aui-tabular mr-1 font-semibold" style="color: var(--aui-brand);" x-text="'#' + row.tache_ordre"></span>
                                                </template>
                                                <span x-text="row.tache_titre"></span>
                                                <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                                    <div class="mt-0.5 text-[11px] font-normal" style="color: var(--aui-text-muted);">
                                                        <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                                        <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                                    </div>
                                                </template>
                                            </div>

                                            {{-- Pied de cadre uniforme : État à gauche | Actions + Éditer + Tâches à droite --}}
                                            <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5" @click.stop>
                                                <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.etat_nom"></span>

                                                <div class="inline-flex flex-wrap items-center gap-1">
                                                    <template x-if="row.actions?.choisir_lc_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Faire présenter en Live Coding') }}"
                                                                :disabled="isActionBusy('enc-c-pres-' + row.id)"
                                                                @click="postAction(row.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: row.realisation_tache_id }, 'enc-c-pres-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-c-pres-' + row.id) ? 'fa-spinner fa-spin' : 'fa-video'"></i>
                                                            <span>{{ __('Présenter') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.pause_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-warning-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Mettre cette tâche en pause') }}"
                                                                :disabled="isActionBusy('enc-c-pause-' + row.id)"
                                                                @click="postAction(row.actions.pause_url, {}, 'enc-c-pause-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-c-pause-' + row.id) ? 'fa-spinner fa-spin' : 'fa-pause'"></i>
                                                            <span>{{ __('Pause') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.valider_lc_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Valider le Live Coding et ses pairs') }}"
                                                                :disabled="isActionBusy('enc-c-val-' + row.id)"
                                                                @click="postAction(row.actions.valider_lc_url, {}, 'enc-c-val-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-c-val-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                                                            <span>{{ __('Valider Live Coding') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.non_valide_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-danger-soft aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Marquer cette tâche Non valide') }}"
                                                                :disabled="isActionBusy('enc-c-nv-' + row.id)"
                                                                @click="postAction(row.actions.non_valide_url, {}, 'enc-c-nv-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-c-nv-' + row.id) ? 'fa-spinner fa-spin' : 'fa-ban'"></i>
                                                            <span>{{ __('Non valide') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                                @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                            <i class="fas fa-pen"></i>
                                                        </button>
                                                    </template>
                                                    <button type="button"
                                                            class="aui-btn aui-btn-xs aui-tooltip"
                                                            :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                            data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                            @click="selectStudent(row)">
                                                        <i class="fas fa-tasks"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </article>
                                    </template>
                                </div>
                            </section>
                        </template>
                    </div>

                    {{-- VUE LISTE ENCADREMENT (même groupement que la Vue Cadres) --}}
                    <div class="aui-console-table-wrap" x-show="currentTabView() === 'table' && groupedEncadrement().length > 0" x-cloak>
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Situation') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <template x-for="group in groupedEncadrement()" :key="'enc-lg-' + group.key">
                                <tbody>
                                    <tr style="background-color: var(--aui-surface-subtle);">
                                        <td colspan="2" class="py-1.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex min-w-0 items-center gap-2">
                                                    <span class="aui-badge shrink-0" :class="group.badgeClass" x-text="group.badge"></span>
                                                    <strong class="truncate text-xs" style="color: var(--aui-text);" x-text="group.label"></strong>
                                                    <span class="aui-badge aui-badge-neutral aui-tabular shrink-0"
                                                          x-text="group.count + (group.pct !== null ? (' (' + group.pct + '%)') : '')"></span>
                                                </div>
                                                <template x-if="canBulkEdit && bulkTargetsFromRows(group.rows).ids.length > 0">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                                            @click="openBulkEditForVisibleList(group.rows)">
                                                        <i class="fas fa-pen text-[10px]"></i>
                                                        <span x-text="'Éditer (' + bulkTargetsFromRows(group.rows).ids.length + ')'"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </td>
                                    </tr>
                                    <template x-for="row in group.rows" :key="'enc-l-' + group.key + '-' + row.id">
                                        <tr class="cursor-pointer"
                                            :class="[rowToneClass(row), isStudentSelected(row) ? 'ring-1 ring-inset ring-[var(--aui-brand)]' : '']"
                                            @click="selectStudent(row)"
                                            @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                            <td>
                                                <div class="flex items-center gap-2.5">
                                                    <div class="aui-seat-avatar-wrap">
                                                        <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                        <template x-if="row.has_raised_hand">
                                                            <span class="aui-avatar-hand-badge">
                                                                <i class="fas fa-hand-paper"></i>
                                                            </span>
                                                        </template>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                                            <span x-text="row.apprenant_nom"></span>
                                                            <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.etat_nom"></span>
                                                        </div>
                                                        <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="formatTaskLabel(row.tache_ordre, row.tache_titre)"></div>
                                                <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                                    <div class="text-[10.5px]" style="color: var(--aui-text-muted);">
                                                        <i class="fas fa-folder-open mr-1 text-[9.5px]"></i>
                                                        <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                                    </div>
                                                </template>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-right" @click.stop>
                                                <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                                    <template x-if="row.actions?.choisir_lc_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                                                :disabled="isActionBusy('enc-l-pres-' + row.id)"
                                                                @click="postAction(row.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: row.realisation_tache_id }, 'enc-l-pres-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-l-pres-' + row.id) ? 'fa-spinner fa-spin' : 'fa-video'"></i>
                                                            <span>{{ __('Présenter') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.pause_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-warning-soft aui-btn-xs"
                                                                :disabled="isActionBusy('enc-l-pause-' + row.id)"
                                                                @click="postAction(row.actions.pause_url, {}, 'enc-l-pause-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-l-pause-' + row.id) ? 'fa-spinner fa-spin' : 'fa-pause'"></i>
                                                            <span>{{ __('Pause') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.valider_lc_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                                :disabled="isActionBusy('enc-l-val-' + row.id)"
                                                                @click="postAction(row.actions.valider_lc_url, {}, 'enc-l-val-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-l-val-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                                                            <span>{{ __('Valider Live Coding') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.non_valide_url">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                                                :disabled="isActionBusy('enc-l-nv-' + row.id)"
                                                                @click="postAction(row.actions.non_valide_url, {}, 'enc-l-nv-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('enc-l-nv-' + row.id) ? 'fa-spinner fa-spin' : 'fa-ban'"></i>
                                                            <span>{{ __('Non valide') }}</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                                data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                                @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                            <i class="fas fa-pen"></i>
                                                        </button>
                                                    </template>
                                                    <button type="button"
                                                            class="aui-btn aui-btn-xs aui-tooltip"
                                                            :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                            data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                            @click="selectStudent(row)">
                                                        <i class="fas fa-tasks"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </template>
                        </table>
                    </div>
                </div>

                {{-- ================================================================ --}}
                {{-- ONGLET 4 : VALIDATION (Un seul bouton split unifié partout)      --}}
                {{-- ================================================================ --}}
                <div x-show="activeTab === 'validation'" x-cloak class="space-y-3">
                    <template x-if="filteredValidation().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucune tâche en attente de validation.') }}
                        </div>
                    </template>

                    {{-- VUE CADRES VALIDATION (anatomie uniforme + bouton split unique) --}}
                    <div x-show="currentTabView() === 'classe' && filteredValidation().length > 0" :class="cardsGridClass()" x-cloak>
                        <template x-for="row in filteredValidation()" :key="'val-c-' + row.id">
                            <article class="aui-seat cursor-pointer text-xs"
                                     :class="[row.is_over_48h ? 'aui-seat--raised' : '', isStudentSelected(row) ? 'aui-seat--selected' : '']"
                                     @click="selectStudent(row, 'validation')"
                                     @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                <div class="flex items-center gap-2.5">
                                    <div class="aui-seat-avatar-wrap">
                                        <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                        <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)">
                                            <i :class="activityDotIcon(row)"></i>
                                        </span>
                                        <template x-if="row.has_raised_hand">
                                            <span class="aui-avatar-hand-badge">
                                                <i class="fas fa-hand-paper"></i>
                                            </span>
                                        </template>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate font-semibold" style="color: var(--aui-text);" x-text="row.apprenant_nom"></div>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                            <template x-if="row.pairs_eligibles_count > 0">
                                                <span class="aui-badge aui-badge-success aui-tabular" x-text="'Pairs : ' + row.pairs_eligibles_count"></span>
                                            </template>
                                            <template x-if="row.is_over_48h">
                                                <span class="aui-badge aui-badge-danger">&gt; 48h</span>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <div class="aui-seat-task">
                                    <template x-if="row.tache_ordre !== null && row.tache_ordre !== undefined">
                                        <span class="aui-tabular mr-1 font-semibold" style="color: var(--aui-brand);" x-text="'#' + row.tache_ordre"></span>
                                    </template>
                                    <span x-text="row.tache_titre"></span>
                                    <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                        <div class="mt-0.5 text-[11px] font-normal" style="color: var(--aui-text-muted);">
                                            <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                            <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                        </div>
                                    </template>
                                </div>

                                {{-- Pied de cadre uniforme : État à gauche | Bouton split unique + Éditer + Tâches à droite --}}
                                <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5" @click.stop>
                                    <div class="inline-flex flex-wrap items-center gap-1">
                                        <span class="aui-badge aui-badge-info"
                                              x-text="row.statut_nom || '{{ __('À valider') }}'"></span>
                                        <template x-if="row.has_live_coding">
                                            <span class="aui-badge aui-badge-brand">{{ __('Live Coding') }}</span>
                                        </template>
                                    </div>

                                    <div class="inline-flex items-center gap-1">
                                        <template x-if="row.actions?.valider_url">
                                            <div class="relative inline-flex">
                                                <button type="button"
                                                        class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-r-none"
                                                        :data-aui-tooltip="row.pairs_eligibles_count > 0 ? 'Validation intermédiaire avec ' + row.pairs_eligibles_count + ' pair(s)' : 'Validation intermédiaire'"
                                                        :disabled="isActionBusy('val-c-' + row.id)"
                                                        @click="postAction(row.actions.valider_url, {
                                                            target_code: 'VALIDE_INTERMEDIAIRE',
                                                            avec_pairs: row.pairs_eligibles_count > 0,
                                                            pairs_target_code: 'VALIDE_INTERMEDIAIRE'
                                                        }, 'val-c-' + row.id)">
                                                    <i class="fas" :class="isActionBusy('val-c-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                    <span x-text="row.pairs_eligibles_count > 0 ? ('Val. + Pairs (' + row.pairs_eligibles_count + ')') : 'Val. interm.'"></span>
                                                </button>
                                                <button type="button"
                                                        class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-l-none border-l-0 px-1.5"
                                                        data-aui-tooltip="{{ __('Autres choix de validation') }}"
                                                        :disabled="isActionBusy('val-c-' + row.id)"
                                                        @click.stop="openDropdownId = (openDropdownId === ('val-c-' + row.id) ? null : ('val-c-' + row.id))">
                                                    <i class="fas fa-chevron-down text-[10px]"></i>
                                                </button>
                                                <div x-show="openDropdownId === ('val-c-' + row.id)"
                                                     x-cloak
                                                     class="absolute right-0 top-7 w-60 rounded-lg border p-1 text-left text-xs"
                                                     style="z-index: var(--aui-z-dropdown); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                            @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: false }, 'val-c-' + row.id)">
                                                        <i class="fas fa-check-circle"></i>{{ __('Valider (sans pairs)') }}
                                                    </button>
                                                    <template x-if="row.pairs_eligibles_count > 0">
                                                        <div>
                                                            <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                    @click="postAction(row.actions.valider_url, { target_code: 'VALIDE_INTERMEDIAIRE', avec_pairs: false }, 'val-c-' + row.id)">
                                                                <i class="fas fa-check"></i>{{ __('Validation intermédiaire (sans pairs)') }}
                                                            </button>
                                                            <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                    @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'APPROVED' }, 'val-c-' + row.id)">
                                                                <i class="fas fa-check-double"></i>
                                                                <span x-text="'Valider + Pairs en Validé (' + row.pairs_eligibles_count + ')'"></span>
                                                            </button>
                                                            <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                    @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'VALIDE_INTERMEDIAIRE' }, 'val-c-' + row.id)">
                                                                <i class="fas fa-forward"></i>
                                                                <span x-text="'Valider + Pairs en Val. interm. (' + row.pairs_eligibles_count + ')'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                    data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                    @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        </template>
                                        <button type="button"
                                                class="aui-btn aui-btn-xs aui-tooltip"
                                                :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                @click="selectStudent(row, 'validation')">
                                            <i class="fas fa-tasks"></i>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- VUE LISTE VALIDATION --}}
                    <div class="aui-console-table-wrap" x-show="currentTabView() === 'table' && filteredValidation().length > 0">
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Tâche') }}</th>
                                    <th>{{ __('Priorité & Pairs') }}</th>
                                    <th class="text-right">{{ __('Action rapide') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredValidation()" :key="'val-l-' + row.id">
                                    <tr class="cursor-pointer"
                                        :class="[rowToneClass(row), isStudentSelected(row) ? 'ring-1 ring-inset ring-[var(--aui-brand)]' : '']"
                                        @click="selectStudent(row, 'validation')"
                                        @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">
                                        <td>
                                            <div class="flex items-center gap-2.5">
                                                <div class="aui-seat-avatar-wrap">
                                                    <div class="aui-seat-avatar" :class="avatarRingClass(row)" x-text="row.avatar_initials || 'AP'"></div>
                                                    <template x-if="row.has_raised_hand">
                                                        <span class="aui-avatar-hand-badge">
                                                            <i class="fas fa-hand-paper"></i>
                                                        </span>
                                                    </template>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="font-semibold" x-text="row.apprenant_nom"></div>
                                                    <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="formatTaskLabel(row.tache_ordre, row.tache_titre)"></div>
                                                <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                                                    <div class="text-[10.5px]" style="color: var(--aui-text-muted);">
                                                        <i class="fas fa-folder-open mr-1 text-[9.5px]"></i>
                                                        <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                                                    </div>
                                                </template>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1">
                                                <span class="aui-badge aui-badge-info"
                                                      x-text="row.statut_nom || '{{ __('À valider') }}'"></span>
                                                <template x-if="row.has_live_coding">
                                                    <span class="aui-badge aui-badge-brand">{{ __('Live Coding') }}</span>
                                                </template>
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
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-r-none"
                                                                :data-aui-tooltip="row.pairs_eligibles_count > 0 ? 'Validation intermédiaire avec ' + row.pairs_eligibles_count + ' pair(s)' : 'Validation intermédiaire'"
                                                                :disabled="isActionBusy('val-l-main-' + row.id)"
                                                                @click="postAction(row.actions.valider_url, {
                                                                    target_code: 'VALIDE_INTERMEDIAIRE',
                                                                    avec_pairs: row.pairs_eligibles_count > 0,
                                                                    pairs_target_code: 'VALIDE_INTERMEDIAIRE'
                                                                }, 'val-l-main-' + row.id)">
                                                            <i class="fas" :class="isActionBusy('val-l-main-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                            <span x-text="row.pairs_eligibles_count > 0 ? ('Val. interm. + Pairs (' + row.pairs_eligibles_count + ')') : 'Val. intermédiaire'"></span>
                                                        </button>
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-l-none border-l-0 px-1.5"
                                                                data-aui-tooltip="{{ __('Autres choix de validation') }}"
                                                                :disabled="isActionBusy('val-l-main-' + row.id)"
                                                                @click.stop="openDropdownId = (openDropdownId === ('val-l-' + row.id) ? null : ('val-l-' + row.id))">
                                                            <i class="fas fa-chevron-down text-[10px]"></i>
                                                        </button>
                                                        <div x-show="openDropdownId === ('val-l-' + row.id)"
                                                             x-cloak
                                                             class="absolute right-0 top-7 w-60 rounded-lg border p-1 text-left text-xs"
                                                             style="z-index: var(--aui-z-dropdown); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                                                            <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                    @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: false }, 'val-l-main-' + row.id)">
                                                                <i class="fas fa-check-circle"></i>{{ __('Valider (sans pairs)') }}
                                                            </button>
                                                            <template x-if="row.pairs_eligibles_count > 0">
                                                                <div>
                                                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                            @click="postAction(row.actions.valider_url, { target_code: 'VALIDE_INTERMEDIAIRE', avec_pairs: false }, 'val-l-main-' + row.id)">
                                                                        <i class="fas fa-check"></i>{{ __('Validation intermédiaire (sans pairs)') }}
                                                                    </button>
                                                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                            @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'APPROVED' }, 'val-l-main-' + row.id)">
                                                                        <i class="fas fa-check-double"></i>
                                                                        <span x-text="'Valider + Pairs en Validé (' + row.pairs_eligibles_count + ')'"></span>
                                                                    </button>
                                                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                                            @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'VALIDE_INTERMEDIAIRE' }, 'val-l-main-' + row.id)">
                                                                        <i class="fas fa-forward"></i>
                                                                        <span x-text="'Valider + Pairs en Val. interm. (' + row.pairs_eligibles_count + ')'"></span>
                                                                    </button>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>
                                                <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                                            data-aui-tooltip="{{ __('Éditer la tâche') }}"
                                                            @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                </template>
                                                <button type="button"
                                                        class="aui-btn aui-btn-xs aui-tooltip"
                                                        :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                        data-aui-tooltip="{{ __('Afficher les tâches à droite') }}"
                                                        @click="selectStudent(row, 'validation')">
                                                    <i class="fas fa-tasks"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ================================================================ --}}
                {{-- ONGLET 5 : ASSIDUITÉ DU JOUR (déplacé après Validation)          --}}
                {{-- ================================================================ --}}
                <div x-show="activeTab === 'assiduite'" x-cloak class="space-y-3">
                    <template x-if="filteredAbsents().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __("Aucune séance ouverte ou absent aujourd'hui.") }}
                        </div>
                    </template>

                    {{-- VUE CADRES ASSIDUITÉ --}}
                    <div x-show="currentTabView() === 'classe' && filteredAbsents().length > 0"
                         class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                        <template x-for="row in filteredAbsents()" :key="'abs-c-' + row.id">
                            <article class="aui-seat text-xs"
                                     :class="row.est_cloturee ? '' : 'aui-seat--warning'">
                                <div class="flex items-center justify-between gap-2 font-semibold">
                                    <span class="truncate" style="color: var(--aui-text);" x-text="row.groupe_nom + ' · ' + row.code_seance"></span>
                                    <span class="aui-badge aui-tabular shrink-0"
                                          :class="row.est_cloturee ? 'aui-badge-neutral' : 'aui-badge-amber'"
                                          x-text="row.est_cloturee ? 'Clôturée' : ('Validés ' + row.valides_count + '/' + row.total_apprenants)"></span>
                                </div>

                                <template x-if="(row.non_valides_labels || []).length > 0">
                                    <div class="rounded-md px-2 py-1 text-[11px]"
                                         style="background-color: var(--aui-status-amber-soft); color: var(--aui-status-amber-text);">
                                        <strong>{{ __('Non validés :') }}</strong>
                                        <span x-text="row.non_valides_labels.join(', ')"></span>
                                    </div>
                                </template>

                                <template x-if="(row.absents_labels || []).length > 0">
                                    <div class="rounded-md px-2 py-1 text-[11px]"
                                         style="background-color: var(--aui-status-danger-soft); color: var(--aui-status-danger-text);">
                                        <strong>{{ __('Absents :') }}</strong>
                                        <span x-text="row.absents_labels.join(', ')"></span>
                                    </div>
                                </template>

                                <div class="mt-auto flex flex-wrap items-center justify-end gap-1.5 pt-1">
                                    <template x-if="row.actions?.appel_modal_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                                data-aui-tooltip="{{ __('Ouvrir la feuille d\'appel') }}"
                                                @click="openPresenceModal(row)">
                                            <i class="fas fa-clipboard-check"></i>{{ __('Appel') }}
                                        </button>
                                    </template>
                                    <template x-if="row.actions?.valider_confirmes_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                                data-aui-tooltip="{{ __('Valider toutes les présences confirmées') }}"
                                                :disabled="isActionBusy('abs-val-' + row.id)"
                                                @click="postAction(row.actions.valider_confirmes_url, {}, 'abs-val-' + row.id)">
                                            <i class="fas" :class="isActionBusy('abs-val-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                            <span x-text="isActionBusy('abs-val-' + row.id) ? '{{ __('En cours...') }}' : '{{ __('Valider confirmés') }}'"></span>
                                        </button>
                                    </template>
                                    <template x-if="row.actions?.cloturer_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-danger-soft aui-btn-xs aui-tooltip"
                                                data-aui-tooltip="{{ __('Clôturer définitivement la saisie d\'absence') }}"
                                                :disabled="isActionBusy('abs-close-' + row.id)"
                                                @click="confirmCloseSeance(row)">
                                            <i class="fas" :class="isActionBusy('abs-close-' + row.id) ? 'fa-spinner fa-spin' : 'fa-lock'"></i>
                                            <span x-text="isActionBusy('abs-close-' + row.id) ? '{{ __('Clôture...') }}' : '{{ __('Clôturer saisie') }}'"></span>
                                        </button>
                                    </template>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- VUE LISTE ASSIDUITÉ --}}
                    <div class="aui-console-table-wrap" x-show="currentTabView() === 'table' && filteredAbsents().length > 0" x-cloak>
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Séance & Groupe') }}</th>
                                    <th>{{ __('Statut & Absents') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredAbsents()" :key="'abs-l-' + row.id">
                                    <tr :class="row.est_cloturee ? '' : 'aui-table-row-amber'">
                                        <td class="font-semibold" x-text="row.groupe_nom + ' · ' + row.code_seance"></td>
                                        <td>
                                            <div class="space-y-1">
                                                <span class="aui-badge aui-tabular"
                                                      :class="row.est_cloturee ? 'aui-badge-neutral' : 'aui-badge-amber'"
                                                      x-text="row.est_cloturee ? 'Clôturée' : ('Validés ' + row.valides_count + '/' + row.total_apprenants)"></span>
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
                                            </div>
                                        </td>
                                        <td class="text-right">
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                                <template x-if="row.actions?.appel_modal_url">
                                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="openPresenceModal(row)">
                                                        <i class="fas fa-clipboard-check"></i>{{ __('Appel') }}
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.valider_confirmes_url">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                            :disabled="isActionBusy('abs-val-' + row.id)"
                                                            @click="postAction(row.actions.valider_confirmes_url, {}, 'abs-val-' + row.id)">
                                                        <i class="fas" :class="isActionBusy('abs-val-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                        <span>{{ __('Valider confirmés') }}</span>
                                                    </button>
                                                </template>
                                                <template x-if="row.actions?.cloturer_url">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                                            :disabled="isActionBusy('abs-close-' + row.id)"
                                                            @click="confirmCloseSeance(row)">
                                                        <i class="fas" :class="isActionBusy('abs-close-' + row.id) ? 'fa-spinner fa-spin' : 'fa-lock'"></i>
                                                        <span>{{ __('Clôturer saisie') }}</span>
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
            </div>
        </section>

        {{-- ZONE 3 : Panneau Droit Split Intégré (100 % Tâches contextuelles apprenant) --}}
        @include('PkgConsolePilotage::consolePilotage._right_panel')
    </div>

    {{-- OVERLAY : Modales CRUD V3 natives empilables (zéro iframe) --}}
    @include('PkgConsolePilotage::consolePilotage._app_modal')
</div>
@endsection
