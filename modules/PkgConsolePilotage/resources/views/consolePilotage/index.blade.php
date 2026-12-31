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
        'initialUiPrefs' => $initialUiPrefs ?? ['urgences_only' => false, 'right_panel_hidden' => false],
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
        activiteView: 'table',
        activiteFilter: 'all',
        valFilter: 'all',
        urgencyOnly: Boolean(cfg.initialUiPrefs?.urgences_only),
        rightPanelUserHidden: Boolean(cfg.initialUiPrefs?.right_panel_hidden),
        rightPanelForceOpen: false,
        search: '',
        openDropdownId: null,
        loading: false,
        isStale: false,
        drawerTask: null,
        activePresenceSeance: null,
        crudModalFullUrls: {
            realisationTache: '',
            suiviAccompagnement: '',
            presence: '',
        },

        init() {
            window.setInterval(() => {
                if (!document.hidden) this.checkFreshness();
            }, 20000);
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

        hasRightPanelData() {
            return ((this.snapshot.aide?.rows || []).length + (this.snapshot.absents?.rows || []).length) > 0;
        },

        rightPanelCount() {
            return (this.snapshot.aide?.rows || []).length + (this.snapshot.absents?.rows || []).length;
        },

        isRightPanelVisible() {
            if (!this.hasRightPanelData()) {
                return this.rightPanelForceOpen;
            }
            return !this.rightPanelUserHidden;
        },

        async saveUiPreferences(patch) {
            if (!this.urls.savePreferences || !window.GappUI?.HttpClient) return;
            try {
                await window.GappUI.HttpClient.post(this.urls.savePreferences, patch);
            } catch (_) {
                // Best-effort persistence
            }
        },

        async toggleUrgencyOnly() {
            this.urgencyOnly = !this.urgencyOnly;
            await this.saveUiPreferences({ urgences_only: this.urgencyOnly });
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

        rowBorderStyle(tone) {
            const map = {
                danger: 'border-left: 4px solid var(--aui-status-danger); background-color: var(--aui-row-danger-bg);',
                amber: 'border-left: 4px solid var(--aui-status-amber); background-color: var(--aui-row-amber-bg);',
                brand: 'border-left: 4px solid var(--aui-brand); background-color: var(--aui-row-info-bg);',
                info: 'border-left: 4px solid var(--aui-status-info);',
                success: 'border-left: 4px solid var(--aui-status-success);',
                neutral: 'border-left: 4px solid var(--aui-status-neutral);',
            };
            return map[tone] || map.neutral;
        },

        statutLabel(row) {
            return {
                MULTIPLE: 'Doublon (' + (row.in_progress_count || 2) + ' tâches)',
                SANS_TACHE_30: 'Sans tâche >= 30 min',
                BESOIN_AIDE: "Besoin d'aide",
                ABSENT: 'Absent',
                OK: 'En cours conforme',
            }[row.statut_code] || row.statut_code || '—';
        },

        encadrementTabLabel() {
            const s = this.snapshot.badges?.encadrement || {};
            if (s.lc_n1_running) return 'Live Coding N1';
            if (s.lc_n1_ready) return 'Live Coding prêt';
            if (s.tuto_ordre) return 'Tuto #' + s.tuto_ordre;
            return 'Encadrement';
        },

        matchesSearch(values) {
            const q = (this.search || '').trim().toLowerCase();
            if (!q) return true;
            return values.some(v => String(v || '').toLowerCase().includes(q));
        },

        filteredActivite() {
            return (this.snapshot.activite || []).filter(r => {
                if (this.urgencyOnly && !r.is_urgent) return false;
                if (this.activiteFilter === 'hors_cadre' && !r.is_urgent) return false;
                if (['N1', 'N2', 'N3'].includes(this.activiteFilter) && (r.parcours_code !== this.activiteFilter || r.statut_code === 'ABSENT')) return false;
                if (this.activiteFilter === 'ABSENT' && r.statut_code !== 'ABSENT') return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.parcours_code, r.statut_code]);
            });
        },

        filteredEncadrement() {
            return (this.snapshot.encadrement?.rows || []).filter(r => {
                if (this.urgencyOnly && !r.is_urgent) return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.etat_nom]);
            });
        },

        filteredValidation() {
            return (this.snapshot.validation || []).filter(r => {
                if (this.urgencyOnly && !r.is_urgent) return false;
                if (this.valFilter === 'p1' && r.priorite !== 1) return false;
                if (this.valFilter === 'p2' && r.priorite !== 2) return false;
                if (this.valFilter === 'over48' && !r.is_over_48h) return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.projet_titre]);
            });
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
                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur lors de l\'action.');
            }
        },

        async confirmCloseSeance(row) {
            if (!window.confirm('Clôturer la saisie d\'absence pour la séance ' + row.code_seance + ' ?')) return;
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
                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Impossible d\'ouvrir le tiroir.');
            }
        },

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

    {{-- ZONE 1 : Barre de Contexte, Urgences & Fraîcheur (zéro ruban redondant) --}}
    <div class="aui-card flex flex-wrap items-center justify-between gap-2.5 px-4 py-2.5">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs"
                  style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);">
                <i class="fas fa-sliders-h"></i>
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
            </button>

            <button type="button"
                    class="aui-btn aui-btn-sm"
                    :class="isRightPanelVisible() ? 'aui-btn-soft' : 'aui-btn-secondary'"
                    @click="toggleRightPanel()"
                    :title="isRightPanelVisible() ? '{{ __('Masquer le panneau Aide & Absences') }}' : '{{ __('Afficher le panneau Aide & Absences') }}'">
                <i class="fas" :class="isRightPanelVisible() ? 'fa-eye-slash' : 'fa-columns'"></i>
                <span class="hidden sm:inline">{{ __('Aide & Absences') }}</span>
                <span class="aui-badge aui-tabular"
                      :class="rightPanelCount() > 0 ? 'aui-badge-danger' : 'aui-badge-neutral'"
                      x-text="rightPanelCount()"></span>
            </button>

            <span class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-[11px] aui-tabular"
                  style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                <i class="far fa-clock text-[10px]" style="color: var(--aui-brand);"></i>
                <strong x-text="snapshot.updated_time || '--:--'"></strong>
            </span>

            <button type="button"
                    x-show="isStale"
                    x-cloak
                    :disabled="loading"
                    @click="forceRefresh()"
                    class="aui-btn aui-btn-sm font-semibold"
                    style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);">
                <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }"></i>
                <span>{{ __('Mettre à jour') }}</span>
            </button>

            <span x-show="loading" x-cloak class="aui-spinner h-4 w-4"></span>
        </div>
    </div>

    {{-- CORPS 2 COLONNES : ZONE 2 (Poste Central 8/12 ou 12/12 si zone droite masquée) + ZONE 3 (Accompagnement & Absences) --}}
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-12">
        {{-- ZONE 2 : Poste Central (Onglets enrichis, zéro carte KPI) --}}
        <section class="aui-card flex flex-col overflow-hidden"
                 :class="isRightPanelVisible() ? 'lg:col-span-8' : 'lg:col-span-12'">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-2.5"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="aui-segmented flex-wrap" role="tablist">
                    <button type="button"
                            class="aui-segmented-btn"
                            :class="{ 'is-active': activeTab === 'activite' }"
                            @click="activeTab = 'activite'">
                        <span>{{ __('Activité Séance') }}</span>
                        <span class="aui-badge aui-badge-neutral aui-tabular"
                              x-text="(snapshot.badges?.activite?.en_travail_count ?? 0) + '/' + (snapshot.badges?.activite?.total_non_absents ?? 0)"></span>
                        <template x-if="(snapshot.badges?.activite?.hors_cadre_count ?? 0) > 0">
                            <span class="aui-badge aui-badge-amber aui-tabular"
                                  x-text="(snapshot.badges.activite.hors_cadre_count) + ' !'"></span>
                        </template>
                    </button>

                    <button type="button"
                            class="aui-segmented-btn"
                            :class="{ 'is-active': activeTab === 'encadrement' }"
                            @click="activeTab = 'encadrement'">
                        <span>{{ __('Encadrement & Live Coding') }}</span>
                        <span class="aui-badge aui-badge-info aui-tabular"
                              x-text="encadrementTabLabel()"></span>
                    </button>

                    <button type="button"
                            class="aui-segmented-btn"
                            :class="{ 'is-active': activeTab === 'validation' }"
                            @click="activeTab = 'validation'">
                        <span>{{ __('File de validation') }}</span>
                        <span class="aui-badge aui-badge-info aui-tabular"
                              x-text="snapshot.badges?.validation?.total ?? 0"></span>
                        <template x-if="(snapshot.badges?.validation?.over_48h_count ?? 0) > 0">
                            <span class="aui-badge aui-badge-danger aui-tabular"
                                  x-text="'! ' + snapshot.badges.validation.over_48h_count + ' >48h'"></span>
                        </template>
                    </button>
                </div>

                <div class="flex items-center gap-1.5">
                    <input type="search"
                           x-model="search"
                           class="aui-input aui-input-sm w-44"
                           placeholder="{{ __('Filtrer apprenant / tâche...') }}">
                    <div class="aui-segmented" x-show="activeTab === 'activite'">
                        <button type="button" class="aui-segmented-btn" :class="{ 'is-active': activiteView === 'table' }" @click="activiteView = 'table'" title="{{ __('Vue Tableau') }}">
                            <i class="fas fa-table"></i>
                        </button>
                        <button type="button" class="aui-segmented-btn" :class="{ 'is-active': activiteView === 'cards' }" @click="activiteView = 'cards'" title="{{ __('Vue Cartes') }}">
                            <i class="fas fa-th-large"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="max-h-[72vh] overflow-y-auto p-3.5">
                {{-- ONGLET 1 : ACTIVITÉ SÉANCE --}}
                <div x-show="activeTab === 'activite'" class="space-y-3">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @foreach([
                            ['all', 'Tous'],
                            ['hors_cadre', 'Hors cadre'],
                            ['N1', 'Parcours-N1'],
                            ['N2', 'Parcours-N2'],
                            ['N3', 'Parcours-N3'],
                            ['ABSENT', 'Absents'],
                        ] as [$key, $label])
                            <button type="button"
                                    class="aui-stat-pill"
                                    :class="{ 'is-active': activiteFilter === '{{ $key }}' }"
                                    @click="activiteFilter = '{{ $key }}'">
                                {{ __($label) }}
                            </button>
                        @endforeach
                    </div>

                    <template x-if="filteredActivite().length === 0">
                        <div class="rounded-lg border border-dashed py-8 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucun apprenant sur ce filtre.') }}
                        </div>
                    </template>

                    {{-- Vue Cartes --}}
                    <div x-show="activiteView === 'cards' && filteredActivite().length > 0"
                         class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <template x-for="row in filteredActivite()" :key="'act-c-' + row.id">
                            <div class="cursor-pointer rounded-lg border p-3 text-xs transition"
                                 :style="rowBorderStyle(row.tone) + ' border-color: var(--aui-border);'"
                                 @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold" x-text="row.apprenant_nom"></span>
                                    <span :class="parcoursBadgeClass(row.parcours_code)" x-text="'Parcours-' + (row.parcours_code || 'N1')"></span>
                                </div>
                                <div class="mt-1 truncate text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre || '—'"></div>
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-1.5" @click.stop>
                                    <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="statutLabel(row)"></span>
                                    <div class="inline-flex items-center gap-1">
                                        <template x-if="row.actions?.autoriser_parallele_url">
                                            <button type="button" class="aui-btn aui-btn-warning-soft aui-btn-xs" @click="postAction(row.actions.autoriser_parallele_url)">
                                                <i class="fas fa-check"></i>{{ __('Parallèle') }}
                                            </button>
                                        </template>
                                        <template x-if="row.actions?.taches_modal_url">
                                            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs"
                                                    @click="openRealisationTachesModal(row.apprenant_nom + ' — Tâches', row.actions.taches_scope || {}, row.actions.taches_full_url)">
                                                <i class="fas fa-list"></i>{{ __('Tâches') }}
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Vue Tableau compact --}}
                    <div class="aui-table-wrap" x-show="activiteView === 'table' && filteredActivite().length > 0">
                        <table class="aui-table text-xs">
                            <thead>
                                <tr>
                                    <th>{{ __('Apprenant & Parcours') }}</th>
                                    <th>{{ __('Statut') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredActivite()" :key="'act-' + row.id">
                                    <tr class="cursor-pointer"
                                        :style="rowBorderStyle(row.tone)"
                                        @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                                <span x-text="row.apprenant_nom"></span>
                                                <span :class="parcoursBadgeClass(row.parcours_code)" x-text="'Parcours-' + (row.parcours_code || 'N1')"></span>
                                            </div>
                                            <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre || '—'"></div>
                                        </td>
                                        <td>
                                            <span class="aui-badge"
                                                  :class="toneBadgeClass(row.tone)"
                                                  x-text="statutLabel(row)"></span>
                                        </td>
                                        <td class="text-right" @click.stop>
                                            <div class="inline-flex items-center gap-1">
                                                <template x-if="row.actions?.autoriser_parallele_url">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-warning-soft aui-btn-xs"
                                                            @click="postAction(row.actions.autoriser_parallele_url)">
                                                        <i class="fas fa-check"></i>{{ __('Autoriser parallèle') }}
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
                        </table>
                    </div>
                </div>

                {{-- ONGLET 2 : ENCADREMENT & LIVE CODING --}}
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
                                        :style="rowBorderStyle(row.tone)"
                                        @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                                <span x-text="row.apprenant_nom"></span>
                                                <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.etat_nom"></span>
                                            </div>
                                            <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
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

                {{-- ONGLET 3 : VALIDATION RAPIDE (INBOX ZERO PAIRS) --}}
                <div x-show="activeTab === 'validation'" x-cloak class="space-y-3">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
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
                                        :style="rowBorderStyle(row.tone)"
                                        @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                        <td>
                                            <div class="font-semibold" x-text="row.apprenant_nom"></div>
                                            <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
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

        {{-- ZONE 3 : Colonne Accompagnement (Besoin d'aide T-019) + Assiduité (Absents W-01) — auto-masquée si vide et masquable manuellement --}}
        <aside class="flex flex-col gap-3 lg:col-span-4" x-show="isRightPanelVisible()" x-cloak>
            {{-- Bloc Haut : Besoin d'aide --}}
            <section class="aui-card flex flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b px-3.5 py-2.5"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex items-center gap-1.5 text-xs font-semibold">
                        <i class="fas fa-hands-helping" style="color: var(--aui-status-danger);"></i>
                        <span>{{ __("Besoin d'aide") }}</span>
                        <span class="aui-badge aui-badge-danger aui-tabular" x-text="(snapshot.aide?.rows || []).length"></span>
                    </div>
                    <div class="flex items-center gap-1">
                        <template x-if="snapshot.aide?.historique_modal_url">
                            <button type="button"
                                    class="aui-btn aui-btn-ghost aui-btn-xs"
                                    @click="openSuiviAccompagnementsModal(snapshot.aide.historique_full_url)">
                                {{ __('Historique') }}
                            </button>
                        </template>
                        <button type="button"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                @click="toggleRightPanel()"
                                title="{{ __('Masquer le panneau Aide & Absences') }}">
                            <i class="fas fa-eye-slash text-[11px]"></i>
                        </button>
                    </div>
                </div>
                <div class="max-h-72 space-y-2 overflow-y-auto p-3">
                    <template x-if="(snapshot.aide?.rows || []).length === 0">
                        <p class="py-5 text-center text-xs" style="color: var(--aui-text-muted);">{{ __("Aucune demande d'aide ouverte.") }}</p>
                    </template>
                    <template x-for="row in (snapshot.aide?.rows || [])" :key="'aide-' + row.id">
                        <div class="cursor-pointer rounded-lg border p-2.5 text-xs"
                             :style="rowBorderStyle(row.tone) + ' border-color: var(--aui-border);'"
                             @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                            <div class="flex items-center justify-between gap-1 font-semibold">
                                <span x-text="row.apprenant_nom"></span>
                                <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.source"></span>
                            </div>
                            <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
                            <div class="mt-2 flex items-center justify-end gap-1" @click.stop>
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
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Bloc Bas : Absents du jour (Formateur responsable + Clôture saisie d'absence) --}}
            <section class="aui-card flex flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b px-3.5 py-2.5"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex items-center gap-1.5 text-xs font-semibold">
                        <i class="fas fa-user-times" style="color: var(--aui-status-amber);"></i>
                        <span>{{ __('Absents du jour') }}</span>
                    </div>
                    <span class="aui-badge aui-badge-neutral aui-tabular"
                          x-text="(snapshot.badges?.absents?.total_absents ?? 0) + ' abs.'"></span>
                </div>
                <div class="max-h-60 space-y-2 overflow-y-auto p-3 text-xs">
                    <template x-if="(snapshot.absents?.rows || []).length === 0">
                        <p class="py-5 text-center" style="color: var(--aui-text-muted);">{{ __('Aucune séance active ou absent aujourd\'hui.') }}</p>
                    </template>
                    <template x-for="row in (snapshot.absents?.rows || [])" :key="'abs-' + row.id">
                        <div class="space-y-1.5 rounded-lg border p-2.5"
                             :style="rowBorderStyle(row.tone) + ' border-color: var(--aui-border);'">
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

    {{-- OVERLAY 2 : Modale applicative embarquée (<x-ui.modal size="xl">) --}}
    @include('PkgConsolePilotage::consolePilotage._app_modal')
</div>
@endsection
