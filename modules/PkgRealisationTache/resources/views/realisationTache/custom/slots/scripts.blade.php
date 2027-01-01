@php
    $rtSvc = app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class);
    $rtAuthUser = auth()->user();
    $rtActiveRoleService = app(\Modules\Core\Services\ActiveRoleService::class);

    $rtIsKanbanApprenantOnly = $isKanbanApprenantOnly
        ?? (bool) ($rtAuthUser
            && $rtActiveRoleService->hasActiveUiRole($rtAuthUser, \Modules\PkgAutorisation\Models\Role::APPRENANT_ROLE)
            && !$rtActiveRoleService->hasActiveUiRole($rtAuthUser, [
                \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE,
                'root',
                \Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE,
            ]));

    $rtKanbanFallbackViewType = $kanbanFallbackViewType
        ?? (($rtAuthUser
            && $rtActiveRoleService->hasActiveUiRole($rtAuthUser, \Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE)
            && !$rtActiveRoleService->hasActiveUiRole($rtAuthUser, [
                \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE,
                'root',
            ])) ? 'table-evaluation' : 'table');

    $rtEtatsByFormateur = $etatsByFormateur ?? $rtSvc->loadEtatsByFormateur();
    $rtAffectationFormateurMap = $affectationFormateurMap ?? $rtSvc->getAffectationFormateurMap();
    $rtDefaultFormateurId = array_key_exists('defaultFilterFormateurId', get_defined_vars())
        ? $defaultFilterFormateurId
        : $rtSvc->resolveDefaultFilterFormateurId();
    $rtEtatFilterEntry = collect($filters ?? [])->firstWhere('field', 'etat_realisation_tache_id');
    $rtInitialEtatModeIsFormateur = is_array($rtEtatFilterEntry)
        ? empty($rtEtatFilterEntry['hidden'])
        : ($rtDefaultFormateurId !== null);

    $rtGridBootstrapConfig = [
        'filterChipLabels' => [
            'RealisationProjet.AffectationProjet.Groupe.Filiere_id' => __('Filière'),
            'RealisationProjet.AffectationProjet.Groupe_id' => __('Groupe'),
            'RealisationProjet.Affectation_projet_id' => __('Projet'),
            'realisation_projet_id' => __('Projet'),
            'tache.equipe_projet_id' => __('Équipe'),
            'etat_realisation_tache_id' => __('Statut'),
            'etatRealisationTache.WorkflowTache.Code' => __('Statut'),
            'RealisationProjet.Apprenant_id' => __('Apprenant'),
            'tache_id' => __('Tâche'),
        ],
        'kanbanGuard' => [
            'isKanbanApprenantOnly' => $rtIsKanbanApprenantOnly,
            'fallbackViewType' => $rtKanbanFallbackViewType,
            'viewPreferenceUrl' => (!($isMany ?? false) && !($embeddedInModal ?? false) && \Illuminate\Support\Facades\Route::has('realisationTaches.viewPreference'))
                ? route('realisationTaches.viewPreference')
                : null,
            'kanbanPerPage' => 1000,
        ],
        'stateFilterSync' => [
            'etatsByFormateur' => $rtEtatsByFormateur,
            'affectationFormateurMap' => $rtAffectationFormateurMap,
            'tachesMeta' => $tachesMeta ?? [],
            'defaultFormateurId' => $rtDefaultFormateurId,
            'initialEtatModeIsFormateur' => $rtInitialEtatModeIsFormateur,
        ],
    ];
@endphp

<script>
window.__rtGridConfigs = window.__rtGridConfigs || {};
window.__rtGridConfigs[@json($channel)] = @json($rtGridBootstrapConfig);
</script>

@once
<script>
window.initRealisationTacheGrid = function (grid) {
    if (!grid) return;
    const cfg = (window.__rtGridConfigs && window.__rtGridConfigs[grid.channel]) || {};

    grid.filterChipLabels = Object.assign({}, grid.filterChipLabels || {}, cfg.filterChipLabels || {});
    if (!grid.isMany) {
        ['RealisationProjet.Apprenant_id', 'RealisationProjet.Affectation_projet_id', 'realisation_projet_id'].forEach((k) => {
            if (!Object.prototype.hasOwnProperty.call(grid.filters, k)) {
                grid.filters[k] = '';
            }
        });
    }

    window.initRealisationTacheKanbanGuard(grid, cfg.kanbanGuard || {});
    window.initRealisationTacheStateFilterSync(grid, cfg.stateFilterSync || {});
};

window.initRealisationTacheKanbanGuard = function (grid, cfg = {}) {
    if (!grid) return;

    const isKanbanApprenantOnly = Boolean(cfg?.isKanbanApprenantOnly);
    const fallbackViewType = cfg?.fallbackViewType || 'table';
    const viewPreferenceUrl = cfg?.viewPreferenceUrl || null;
    const kanbanPerPage = Number(cfg?.kanbanPerPage || 1000);
    const defaultTablePerPage = (grid.perPage && grid.perPage < 500) ? grid.perPage : 25;

    grid.isKanbanApprenantOnly = isKanbanApprenantOnly;
    grid.kanbanFallbackViewType = fallbackViewType;
    grid._tablePerPage = defaultTablePerPage;
    grid.canUseKanban = function () {
        if (this.isMany) return false;
        return this.isKanbanApprenantOnly
            || Boolean(this.filters && (
                this.filters['tache_id']
                || this.filters['RealisationProjet.Apprenant_id']
                || this.filters['realisation_projet_id']
            ));
    };

    if (grid.isMany) {
        return;
    }

    const persistViewPreference = (viewType) => {
        if (!viewPreferenceUrl || !window.GappUI?.HttpClient) return;
        window.GappUI.HttpClient.post(viewPreferenceUrl, { view_type: viewType }).catch(() => {});
    };

    const baseSetViewType = typeof grid.setViewType === 'function'
        ? grid.setViewType.bind(grid)
        : null;

    if (baseSetViewType) {
        grid.setViewType = function (nextType) {
            if (!nextType) return;
            if (nextType === 'kanban' && !this.canUseKanban()) {
                return;
            }
            const prevType = this.viewType;
            persistViewPreference(nextType);

            if (nextType === 'kanban') {
                if (prevType !== 'kanban') {
                    this._tablePerPage = (this.perPage && this.perPage < 500) ? this.perPage : 25;
                }
                this.page = 1;
                this.perPage = kanbanPerPage;
                baseSetViewType('kanban');
                if (prevType !== 'kanban') {
                    this.fetchItems(this.syncUrl);
                }
                return;
            }

            if (prevType === 'kanban') {
                this.page = 1;
                this.perPage = this._tablePerPage || 25;
                baseSetViewType(nextType);
                this.fetchItems(this.syncUrl);
                return;
            }

            return baseSetViewType(nextType);
        };
    }

    if (grid.viewType === 'kanban' && !grid.canUseKanban() && baseSetViewType) {
        grid.perPage = grid._tablePerPage || 25;
        baseSetViewType(fallbackViewType);
    } else if (grid.viewType === 'kanban' && grid.perPage < kanbanPerPage) {
        grid.page = 1;
        grid.perPage = kanbanPerPage;
        grid.fetchItems(grid.syncUrl);
    }

    const enforceKanbanScope = () => {
        if (!grid.isKanbanApprenantOnly && !grid.canUseKanban() && grid.viewType === 'kanban' && baseSetViewType) {
            grid.perPage = grid._tablePerPage || 25;
            grid.page = 1;
            baseSetViewType(fallbackViewType);
        }
    };

    if (typeof grid.$watch === 'function') {
        grid.$watch("filters['tache_id']", enforceKanbanScope);
        grid.$watch("filters['RealisationProjet.Apprenant_id']", enforceKanbanScope);
        grid.$watch("filters['realisation_projet_id']", enforceKanbanScope);
    }
};

window.realisationTacheLivrablesModal = function (cfg = {}) {
    const resolvedCfg = typeof cfg === 'string' ? { channel: cfg } : (cfg || {});
    return {
        channel: resolvedCfg.channel || 'realisationTache',
        channelSlug: resolvedCfg.channelSlug || 'realisationTache',
        livrablesChannel: resolvedCfg.livrablesChannel || 'realisationTache.livrablesRealisations',
        destroyUrlTemplate: resolvedCfg.destroyUrl || '',
        permissions: resolvedCfg.permissions || { create: false, edit: false, destroy: false },
        modalEl: null,
        item: null,

        init() {
            this.modalEl = this.$el.closest('[data-gapp-modal], .iziModal');
            if (this.modalEl && window.GappUI?.IziModalAdapter) {
                window.GappUI.IziModalAdapter.ensureInit(this.modalEl, {
                    title: '{{ __("Livrables de la tâche") }}',
                    width: 760,
                });
            }

            window.addEventListener('realisation-tache:open-livrables', (event) => {
                const detail = event.detail || {};
                if (detail.channel && detail.channel !== this.channel) {
                    return;
                }
                this.item = detail.item || null;
                const visibles = Array.isArray(this.item?.livrables_visibles) ? this.item.livrables_visibles : [];

                if (this.item?.can_manage_livrables && this.permissions.create && visibles.length === 1 && visibles[0]?.manquant === true) {
                    this.openCreateLivrable(visibles[0]);
                    return;
                }

                const taskTitle = this.item?.tache_display_title || this.item?.tache_titre || '';
                const modalTitle = taskTitle
                    ? '{{ __("Livrables") }} : ' + taskTitle
                    : '{{ __("Livrables de la tâche") }}';

                if (this.modalEl && window.GappUI?.IziModalAdapter) {
                    window.GappUI.IziModalAdapter.open(this.modalEl, {
                        title: modalTitle,
                        width: 760,
                    });
                }
            });

            const onLivrableMutated = async (event) => {
                if (event.detail?.channel !== this.livrablesChannel) {
                    return;
                }
                const gridRoot = document.getElementById(this.channelSlug + '-crud');
                const grid = (gridRoot && window.Alpine) ? window.Alpine.$data(gridRoot) : null;
                if (grid && typeof grid.fetchItems === 'function') {
                    grid.lastVersion = null;
                    await grid.fetchItems(false, { silent: true }).catch(() => {});
                    if (this.item?.id && Array.isArray(grid.items)) {
                        const refreshed = grid.items.find((row) => Number(row.id) === Number(this.item.id));
                        if (refreshed) {
                            this.item = refreshed;
                        }
                    }
                }
            };

            window.addEventListener('gapp:saved', onLivrableMutated);
            window.addEventListener('gapp:deleted', onLivrableMutated);
        },

        openCreateLivrable(liv) {
            if (!this.item?.realisation_projet_id || !liv?.livrable_id) {
                return;
            }
            window.dispatchEvent(new CustomEvent('gapp:open-create', {
                detail: {
                    entity: 'livrablesRealisation',
                    channel: this.livrablesChannel,
                    defaults: {
                        realisation_projet_id: Number(this.item.realisation_projet_id),
                        livrable_id: Number(liv.livrable_id),
                        titre: liv.titre || '',
                    },
                    defaultLabels: {
                        realisation_projet_id: this.item.projet_titre || ('#' + this.item.realisation_projet_id),
                        livrable_id: liv.titre || ('#' + liv.livrable_id),
                    },
                    lockedFields: ['realisation_projet_id', 'livrable_id'],
                    editableFields: [],
                },
            }));
        },

        openEditLivrable(liv) {
            if (!liv?.id || liv.manquant) {
                return;
            }
            window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                detail: {
                    entity: 'livrablesRealisation',
                    channel: this.livrablesChannel,
                    id: Number(liv.id),
                    lockedFields: ['realisation_projet_id', 'livrable_id'],
                    editableFields: [],
                },
            }));
        },

        async deleteLivrable(liv) {
            if (!liv?.id || liv.manquant || !this.destroyUrlTemplate) {
                return;
            }
            const confirmed = await window.GappUI?.Notifier?.confirmDelete({
                title: 'Confirmer la suppression',
                text: `Voulez-vous vraiment supprimer « ${liv.titre || 'ce livrable'} » ?`,
            });
            if (!confirmed) {
                return;
            }

            try {
                const res = await window.GappUI.HttpClient.delete(
                    this.destroyUrlTemplate.replace(':id', String(liv.id))
                );
                window.GappUI?.Notifier?.success(res?.message || 'Livrable supprimé avec succès.');
                window.dispatchEvent(new CustomEvent('gapp:deleted', {
                    detail: {
                        entity: 'livrablesRealisation',
                        channel: this.livrablesChannel,
                        id: liv.id,
                    },
                }));
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Erreur lors de la suppression.');
            }
        },

        close() {
            if (this.modalEl && window.GappUI?.IziModalAdapter) {
                window.GappUI.IziModalAdapter.close(this.modalEl);
            }
        }
    };
};

window.initRealisationTacheStateFilterSync = function (grid, cfg = {}) {
    if (!grid || grid.isMany) return;

    const etatsByFormateur = cfg?.etatsByFormateur || {};
    const affectationFormateurMap = cfg?.affectationFormateurMap || {};
    const tachesMeta = cfg?.tachesMeta || {};
    const defaultFormateurId = cfg?.defaultFormateurId ? String(cfg.defaultFormateurId) : null;
    const initialEtatModeIsFormateur = Boolean(cfg?.initialEtatModeIsFormateur);

    let lastResolvedKey = null;

    const resolveEffectiveFormateurId = () => {
        const affId = String(grid.filters?.['RealisationProjet.Affectation_projet_id'] || '');
        if (affId && affectationFormateurMap[affId]) {
            return String(affectationFormateurMap[affId]);
        }
        const tacheId = String(grid.filters?.['tache_id'] || '');
        if (tacheId && tachesMeta[tacheId]?.formateur_id) {
            return String(tachesMeta[tacheId].formateur_id);
        }
        if (grid.filters?.['realisation_projet_id'] && initialEtatModeIsFormateur) {
            return '__server_rp__';
        }
        return defaultFormateurId;
    };

    const syncStateFilter = (shouldRefetchOnClear = false) => {
        const rootEl = typeof grid.gridRootEl === 'function' ? grid.gridRootEl() : grid.$el;
        if (!rootEl) return;

        const etatContainer = rootEl.querySelector('[data-gapp-filter-container="etat_realisation_tache_id"]');
        const workflowContainer = rootEl.querySelector('[data-gapp-filter-container="etatRealisationTache.WorkflowTache.Code"]');
        const etatSelect = etatContainer?.querySelector('select[data-gapp-filter="etat_realisation_tache_id"]');
        const workflowSelect = workflowContainer?.querySelector('select[data-gapp-filter="etatRealisationTache.WorkflowTache.Code"]');

        if (!etatContainer || !workflowContainer || !etatSelect) return;

        const effectiveFormateurId = resolveEffectiveFormateurId();
        if (effectiveFormateurId === '__server_rp__') {
            lastResolvedKey = 'formateur:__server_rp__';
            return;
        }
        const formateurOptions = effectiveFormateurId && Array.isArray(etatsByFormateur[effectiveFormateurId])
            ? etatsByFormateur[effectiveFormateurId]
            : null;

        const modeKey = formateurOptions ? `formateur:${effectiveFormateurId}` : 'workflow:ecole';
        if (lastResolvedKey === modeKey) {
            return;
        }
        lastResolvedKey = modeKey;

        let clearedStaleFilter = false;

        if (formateurOptions) {
            etatContainer.classList.remove('hidden');
            workflowContainer.classList.add('hidden');

            if (grid.filters['etatRealisationTache.WorkflowTache.Code']) {
                grid.filters['etatRealisationTache.WorkflowTache.Code'] = '';
                clearedStaleFilter = true;
                if (workflowSelect && window.GappUI?.Select2Adapter) {
                    window.GappUI.Select2Adapter.syncFromForm(workflowContainer, grid.filters, 'select.select2[data-gapp-filter]');
                }
            }

            const prevEtatVal = String(grid.filters['etat_realisation_tache_id'] || '');
            if (window.GappUI?.Select2Adapter) {
                const nextEtatVal = window.GappUI.Select2Adapter.updateOptions(etatSelect, formateurOptions, prevEtatVal);
                if (prevEtatVal !== '' && String(nextEtatVal || '') === '') {
                    grid.filters['etat_realisation_tache_id'] = '';
                    clearedStaleFilter = true;
                }
            }
        } else {
            etatContainer.classList.add('hidden');
            workflowContainer.classList.remove('hidden');

            if (grid.filters['etat_realisation_tache_id']) {
                grid.filters['etat_realisation_tache_id'] = '';
                clearedStaleFilter = true;
            }
            if (window.GappUI?.Select2Adapter) {
                window.GappUI.Select2Adapter.updateOptions(etatSelect, [], '');
                window.GappUI.Select2Adapter.syncFromForm(workflowContainer, grid.filters, 'select.select2[data-gapp-filter]');
            }
        }

        if (shouldRefetchOnClear && clearedStaleFilter && typeof grid.fetchItems === 'function') {
            setTimeout(() => {
                grid.fetchItems(grid.syncUrl);
            }, 0);
        }
    };

    if (typeof grid.$nextTick === 'function') {
        grid.$nextTick(() => syncStateFilter(false));
    } else {
        syncStateFilter(false);
    }

    if (typeof grid.$watch === 'function') {
        grid.$watch("filters['RealisationProjet.Affectation_projet_id']", () => syncStateFilter(true));
        grid.$watch("filters['tache_id']", () => syncStateFilter(true));
    }

    window.addEventListener('gapp:context-filters-reset', (event) => {
        if (event.detail?.channel === grid.channel) {
            lastResolvedKey = null;
            setTimeout(() => syncStateFilter(false), 0);
        }
    });

    window.addEventListener('gapp:filter-chip-removed', (event) => {
        if (event.detail?.channel === grid.channel) {
            lastResolvedKey = null;
            setTimeout(() => syncStateFilter(true), 0);
        }
    });
};
</script>
@endonce
