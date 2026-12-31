@extends('PkgWidgets::widgetUtilisateur._index')

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'widgetUtilisateur';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgWidgets::PkgWidgets.name');
    $titre = __('PkgWidgets::widgetUtilisateur.plural');
    $wuPermissions = $wuPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'visible', 'titre'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'widgets');

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        ...(!$isMany ? [
            [
                'field' => 'section',
                'placeholder' => __('PkgWidgets::widgetUtilisateur.section'),
                'options' => \Modules\PkgWidgets\Enums\WidgetSectionEnum::options(),
            ],
            [
                'field' => 'type',
                'placeholder' => __('PkgWidgets::widgetUtilisateur.type'),
                'options' => \Modules\PkgWidgets\Enums\WidgetTypeEnum::options(),
            ],
            [
                'field' => 'visible',
                'placeholder' => __('PkgWidgets::widgetUtilisateur.visible'),
                'options' => [
                    ['id' => '1', 'label' => __('Oui')],
                    ['id' => '0', 'label' => __('Non')],
                ],
            ],
        ] : []),
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : array_merge(
            collect($resolvedFilters)
                ->pluck('field')
                ->filter()
                ->mapWithKeys(fn ($field) => [$field => ''])
                ->all(),
            [
                'filiere_id' => (string) ($initialFilterValues['filiere_id'] ?? request()->query('filiere_id', '')),
                'groupe_id' => (string) ($initialFilterValues['groupe_id'] ?? request()->query('groupe_id', '')),
                'apprenant_id' => (string) ($initialFilterValues['apprenant_id'] ?? request()->query('apprenant_id', '')),
                'projet_id' => (string) ($initialFilterValues['projet_id'] ?? request()->query('projet_id', '')),
            ]
        );

    $gridConfig = [
        'entity' => 'widgetUtilisateur',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'reloadOnViewTypeChange' => !$isMany,
        'dragItemKey' => 'widget_id',
        'urls' => [
            'index' => !empty($isDashboardPage) ? route('dashboard.index') : route('widgetUtilisateurs.index'),
            'show' => route('widgetUtilisateurs.show', ['widgetUtilisateur' => ':id']),
            'destroy' => route('widgetUtilisateurs.destroy', ['widgetUtilisateur' => ':id']),
            'bulkDelete' => route('widgetUtilisateurs.bulkDelete'),
            'fieldMeta' => route('widgetUtilisateurs.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('widgetUtilisateurs.patchInline', ['id' => ':id']),
            'dataCalcul' => route('widgetUtilisateurs.dataCalcul'),
            'updateAttributes' => route('widgetUtilisateurs.updateAttributes'),
            'reorder' => route('widgetUtilisateurs.reorder'),
            'notifications' => route('notifications.getUserNotifications'),
        ],
        'defaultSort' => 'ordre',
        'defaultDir' => 'asc',
        'perPage' => $isMany ? 10 : ($initialMeta['per_page'] ?? 25),
        'initialData' => $isMany ? [] : ($initialData ?? []),
        'initialMeta' => $isMany
            ? ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => 0, 'to' => 0]
            : ($initialMeta ?? []),
        'initialStats' => $isMany ? [] : ($initialStats ?? []),
        'initialHiddenWidgets' => $isMany ? [] : ($hiddenWidgets ?? []),
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'viewTypes' => $viewTypes ?? [
            ['type' => 'widgets', 'label' => __('Vue Widgets'), 'icon' => 'fas fa-th-large'],
            ['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'],
        ],
        'defaultViewType' => $isMany ? 'table' : ($serverDefaultViewType ?? $defaultViewType),
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'nonPinnedFilterFields' => !empty($isViewerApprenantContext) ? ['apprenant_id', 'projet_id'] : ['apprenant_id'],
        'widgetViewConfig' => [
            'preview' => $previewContext ?? [
                'active' => false,
                'apprenant_id' => '',
                'label' => '',
                'groupe' => '',
            ],
        ],
        'permissions' => $wuPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
        'refreshInterval' => null,
        'initialVersion' => $isMany ? null : ($initialVersion ?? null),
        'isFilterPinned' => $isMany ? false : ($isFilterPinned ?? false),
    ];

    if (!empty($contextKey) || isset($widgetUtilisateur_scope)) {
        $v1Scope = $scope ?? ($widgetUtilisateur_scope ?? []);
        $channel = 'widgetUtilisateur-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($widgetUtilisateur_editableFields ?? []);
        $widgets = $widgets ?? \Modules\PkgWidgets\Models\Widget::orderBy('ordre')->get();
        $users = $users ?? \Modules\PkgAutorisation\Models\User::orderBy('name')->get(['id', 'name']);

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['viewType'] = 'table';
        $gridConfig['reloadOnViewTypeChange'] = false;
        $gridConfig['perPage'] = $widgetUtilisateurs_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($widgetUtilisateurs_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($widgetUtilisateurs_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($widgetUtilisateurs_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $widgetUtilisateur_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['permissions'] = $widgetUtilisateurs_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $widgetUtilisateurs_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp

@section('widgetUtilisateur-index')
<script type="application/json" id="{{ $channelSlug }}-grid-config">@json($gridConfig)</script>

<div id="{{ $channelSlug }}-crud"
     class="space-y-4"
     x-data="dataGrid(JSON.parse(document.getElementById('{{ $channelSlug }}-grid-config').textContent))"
     x-init="initDashboardFreshnessGuard($data, @js([
         'isMany' => $isMany,
         'checkUrl' => route('widgetUtilisateurs.checkUpdates'),
         'refreshStatsUrl' => route('widgetUtilisateurs.refreshStats'),
         'statsUpdatedAt' => $statsUpdatedAt ?? now()->format('d/m/Y à H:i'),
         'autoUpdatingMsg' => __('Le tableau de bord est en cours de mise à jour...'),
         'refreshSuccessMsg' => __('Données statistiques actualisées.'),
         'refreshErrorMsg' => __('Erreur lors de l\'actualisation.'),
     ]))"
     @if(!$isMany)
         @gapp:view-type-changed="if (!widgetViewConfig?.preview?.active) { window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.saveDashboardSettings') }}', { view_type: $event.detail.viewType, view_context: '{{ !empty($isDashboardPage) ? 'dashboard' : 'crud' }}' }).catch(() => {}); }"
     @endif
     @gapp-widget-stats-refresh.window="refreshAllStats ? refreshAllStats({ silent: true }) : fetchItems(false)"
     @gapp-widget-refresh.window="refreshDashboardNow ? refreshDashboardNow() : fetchItems(false)">

    {{-- Barre principale du Tableau de bord (ActiveUI) --}}
    <div id="{{ $channelSlug }}-card-crud" class="aui-card p-3.5">
        {{-- Ligne 1 : Titre, loader AJAX & actions d'affichage --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs"
                      style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);">
                    <i class="fas fa-chart-pie"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="truncate text-sm font-semibold" style="color: var(--aui-text);"
                        x-text="viewType === 'widgets' ? '{{ __('Tableau de bord') }}' : '{{ !empty($isDashboardPage) ? __('Tableau de bord') : __('PkgWidgets::widgetUtilisateur.plural') }}'"></h2>
                </div>
                @if(!empty($apprenantGroupeLabel) && empty($previewContext['active']))
                    <span class="aui-badge aui-badge-info"
                          data-dashboard-apprenant-groupe="1"
                          title="{{ __('Votre groupe') }}">
                        <i class="fas fa-users text-[10px]"></i>
                        <span>{{ $apprenantGroupeLabel }}</span>
                    </span>
                @endif
                <span class="inline-flex h-5 w-5 items-center justify-center" aria-live="polite">
                    <span x-show="loading" x-cloak class="aui-spinner h-4 w-4" title="{{ __('Chargement...') }}"></span>
                </span>
                <span x-show="isAutoUpdating"
                      x-cloak
                      data-dashboard-auto-updating="1"
                      role="status"
                      aria-live="polite"
                      class="inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-[11px] font-medium"
                      style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                    <i class="fas fa-sync-alt fa-spin text-[10px]"></i>
                    <span>{{ __('Mise à jour du tableau de bord en cours...') }}</span>
                </span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                @if(!$isMany)
                    {{-- Horodatage compact de fraîcheur + bouton unique « Mettre à jour » affiché uniquement si le tableau de bord n'est pas à jour --}}
                    <span x-show="viewType === 'widgets'"
                          data-dashboard-stats-freshness="1"
                          class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-[11px] aui-tabular"
                          style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);"
                          title="{{ __('Date de dernière mise à jour des données du tableau de bord') }}">
                        <i class="far fa-clock text-[10px]" style="color: var(--aui-brand);"></i>
                        <span class="hidden md:inline">{{ __('Mis à jour le') }}</span>
                        <strong x-text="statsUpdatedAt || '{{ $statsUpdatedAt ?? now()->format('d/m/Y à H:i') }}'"></strong>
                    </span>

                    <button type="button"
                            x-show="viewType === 'widgets' && isDashboardStale"
                            x-cloak
                            data-dashboard-refresh-btn="1"
                            data-dashboard-global-refresh-stats="1"
                            :disabled="refreshingStats || loading"
                            @click.prevent="refreshAllStats()"
                            class="aui-btn aui-btn-sm font-semibold"
                            style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);"
                            title="{{ __('Des changements sont disponibles — cliquer pour actualiser les statistiques et le Tableau de bord') }}">
                        <i class="fas fa-sync-alt" :class="{ 'fa-spin': refreshingStats || loading }"></i>
                        <span>{{ __('Mettre à jour') }}</span>
                    </button>

                    {{-- Guide utilisateur --}}
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-sm"
                            data-guide-button="inline"
                            title="{{ __('Consulter le guide utilisateur') }}"
                            @click.prevent="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(null, null, { viewType: viewType, apprenant_id: filters?.apprenant_id || '' }); }">
                        <i class="far fa-question-circle"></i>
                        <span class="hidden sm:inline">{{ __('Aide') }}</span>
                    </button>

                    {{-- Menu Affichage (Dropdown Alpine ActiveUI) --}}
                    <div class="relative"
                         x-show="!widgetViewConfig?.preview?.active && (viewType === 'widgets' || permissions.edit)"
                         x-data="{
                             menuOpen: false,
                             uiScale: Number({{ (float) ($initialUiScale ?? 1.0) }}),
                             init() {
                                 this.applyScale(this.uiScale);
                             },
                             applyScale(val) {
                                 const container = document.getElementById('{{ $channelSlug }}-widgets-container');
                                 if (container) {
                                     container.style.setProperty('--aui-widget-scale', String(val));
                                     container.style.setProperty('--gapp-widget-scale', String(val));
                                 }
                                 window.dispatchEvent(new CustomEvent('gapp-dashboard-scale-change', { detail: { uiScale: val } }));
                             },
                             setScale(next) {
                                 const clamped = Math.max(0.8, Math.min(1.3, Math.round(Number(next) * 10) / 10));
                                 if (clamped === this.uiScale) return;
                                 this.uiScale = clamped;
                                 this.applyScale(this.uiScale);
                                 window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.saveDashboardSettings') }}', { ui_scale: this.uiScale })
                                     .catch((e) => window.GappUI?.Notifier?.error(e.message));
                             }
                         }"
                         @click.outside="menuOpen = false"
                         @keydown.escape.window="menuOpen = false"
                         @gapp-dashboard-scale-reset.window="uiScale = 1.0; applyScale(1.0); window.__gappWidgetDisplayModes = {};">
                        <button type="button"
                                @click="menuOpen = !menuOpen"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                :aria-expanded="menuOpen"
                                title="{{ __('Préférences d\'affichage') }}">
                            <i class="fas fa-cog"></i>
                            <span class="hidden sm:inline">{{ __('Affichage') }}</span>
                            <template x-if="permissions.edit && hiddenWidgets.length > 0">
                                <span class="aui-badge aui-badge-success px-1.5 py-0 text-[10px]" x-text="hiddenWidgets.length"></span>
                            </template>
                            <i class="fas fa-chevron-down text-[10px] opacity-65"></i>
                        </button>

                        <div x-show="menuOpen"
                             x-cloak
                             x-transition.opacity.duration.120ms
                             class="absolute right-0 mt-1.5 w-64 rounded-lg border p-2 text-xs"
                             style="z-index: calc(var(--aui-z-dropdown) + 10); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">

                            {{-- Zoom taille A- / 100% / A+ --}}
                            <template x-if="viewType === 'widgets'">
                                <div class="flex items-center justify-between px-1.5 py-1.5">
                                    <span class="font-semibold" style="color: var(--aui-text-secondary);">{{ __('Taille') }}</span>
                                    <div class="inline-flex items-center gap-1" role="group" aria-label="{{ __('Taille du tableau de bord') }}">
                                        <button type="button"
                                                class="aui-btn aui-btn-secondary aui-btn-xs px-2"
                                                title="{{ __('Réduire la taille') }}"
                                                :disabled="uiScale <= 0.8"
                                                @click.stop="setScale(uiScale - 0.1)">A-</button>
                                        <button type="button"
                                                class="aui-btn aui-btn-secondary aui-btn-xs aui-tabular px-2"
                                                title="{{ __('Réinitialiser à 100 %') }}"
                                                @click.stop="setScale(1.0)"
                                                x-text="Math.round(uiScale * 100) + ' %'"></button>
                                        <button type="button"
                                                class="aui-btn aui-btn-secondary aui-btn-xs px-2"
                                                title="{{ __('Agrandir la taille') }}"
                                                :disabled="uiScale >= 1.3"
                                                @click.stop="setScale(uiScale + 0.1)">A+</button>
                                    </div>
                                </div>
                            </template>

                            {{-- Widgets masqués --}}
                            <template x-if="permissions.edit && hiddenWidgets.length > 0">
                                <div class="mt-1 border-t pt-1.5" style="border-color: var(--aui-border);">
                                    <p class="px-1.5 py-1 text-[11px] font-semibold" style="color: var(--aui-text-muted);">
                                        {{ __('Widgets masqués') }} (<span x-text="hiddenWidgets.length"></span>)
                                    </p>
                                    <div class="max-h-44 space-y-0.5 overflow-y-auto">
                                        <template x-for="hw in hiddenWidgets" :key="'hw-' + hw.widget_id">
                                            <button type="button"
                                                    class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left hover:bg-[var(--aui-surface-subtle)]"
                                                    @click="menuOpen = false; window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: hw.widget_id, visible: true }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                                                <span class="truncate">
                                                    <i :class="hw.icon + ' mr-1.5'" style="color: var(--aui-brand);"></i>
                                                    <span x-text="hw.titre"></span>
                                                </span>
                                                <i class="fas fa-eye shrink-0" style="color: var(--aui-status-success);"></i>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            @if(!empty($canManageGroupeDashboard))
                                <div class="mt-1 border-t pt-1.5" style="border-color: var(--aui-border);">
                                    <a href="{{ route('widgetUtilisateurs.groupeDashboard.index') }}"
                                       class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 font-medium hover:bg-[var(--aui-surface-subtle)]"
                                       style="color: var(--aui-brand);">
                                        <i class="fas fa-sliders-h"></i>{{ __('Paramétrer les apprenants') }}
                                    </a>
                                </div>
                            @endif

                            <template x-if="permissions.edit">
                                <div class="mt-1 border-t pt-1.5" style="border-color: var(--aui-border);">
                                    <button type="button"
                                            class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left font-medium hover:bg-[var(--aui-status-danger-soft)]"
                                            style="color: var(--aui-status-danger-text);"
                                            @click="menuOpen = false; window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.resetPreferences') }}').then((res) => { window.GappUI.Notifier.success(res.message); window.dispatchEvent(new CustomEvent('gapp-dashboard-scale-reset')); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                                        <i class="fas fa-undo"></i>{{ __('Réinitialiser par défaut') }}
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif

                {{-- Switcher Vue Widgets / Vue Tableau --}}
                <template x-if="viewTypes.length > 1">
                    <div class="aui-segmented" role="group" aria-label="{{ __('Mode d\'affichage') }}">
                        <template x-for="vt in viewTypes" :key="vt.type">
                            <button type="button"
                                    class="aui-segmented-btn"
                                    :class="{ 'is-active': viewType === vt.type }"
                                    :aria-pressed="viewType === vt.type ? 'true' : 'false'"
                                    :title="vt.label"
                                    :aria-label="vt.label"
                                    @click="if (vt.type === 'widgets') selectedIds = []; setViewType(vt.type)">
                                <i :class="vt.icon"></i>
                                <span class="hidden sm:inline" x-text="vt.label.replace(/^Vue\s+/i, '')"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        {{-- Ligne 2 : Bandeau Filtres Contexte (Vue Widgets) / Statistiques (Vue Tableau) & actions filtre --}}
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t pt-3"
             style="border-color: var(--aui-border);"
             x-show="viewType === 'table' || {{ (!$isMany && !empty($filterContextConfig['enabled'])) ? 'true' : 'false' }} || hasActiveFilters">
            <div class="flex flex-1 flex-wrap items-center gap-2">
                @if(!$isMany && !empty($filterContextConfig['enabled']))
                    <div x-show="viewType === 'widgets'">
                        @include('PkgWidgets::widgetUtilisateur.custom._filter_context_bar', [
                            'filterContextConfig' => $filterContextConfig,
                            'channelSlug' => $channelSlug,
                        ])
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-1.5" x-show="viewType === 'table'" x-cloak>
                    <i class="fas fa-chart-bar text-xs" style="color: var(--aui-brand);"></i>
                    <template x-for="stat in visibleStats" :key="stat.code || stat.label">
                        <button type="button"
                                class="aui-badge transition"
                                :class="stat.filterField && String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? 'aui-badge-brand' : 'aui-badge-neutral'"
                                @click="stat.filterField ? applyFilterStat(stat.filterField, String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? '' : stat.filterValue) : null">
                            <i :class="stat.icon || 'fas fa-chart-pie'"></i>
                            <span x-text="stat.label"></span> : <strong class="aui-tabular" x-text="stat.value ?? 0"></strong>
                        </button>
                    </template>

                    <template x-if="overflowStats.length > 0">
                        <div class="relative" x-data="{ openExtra: false }" @click.outside="openExtra = false">
                            <button type="button"
                                    @click="openExtra = !openExtra"
                                    class="aui-btn aui-btn-secondary aui-btn-xs"
                                    title="{{ __('Autres statistiques') }}">
                                ...
                            </button>
                            <div x-show="openExtra" x-cloak class="absolute left-0 mt-1 w-56 rounded-lg border py-1 text-xs"
                                 style="z-index: calc(var(--aui-z-dropdown) + 10); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                                <template x-for="extraStat in overflowStats" :key="extraStat.code || extraStat.label">
                                    <button type="button"
                                            class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[var(--aui-surface-subtle)]"
                                            @click="openExtra = false; extraStat.filterField ? applyFilterStat(extraStat.filterField, String(filters[extraStat.filterField] ?? '') === String(extraStat.filterValue) ? '' : extraStat.filterValue) : null">
                                        <span class="truncate">
                                            <i :class="(extraStat.icon || 'fas fa-folder') + ' mr-1.5'" style="color: var(--aui-brand);"></i>
                                            <span x-text="extraStat.label"></span>
                                        </span>
                                        <span class="aui-badge aui-badge-info aui-tabular" x-text="extraStat.value ?? 0"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center gap-1.5" x-show="hasActiveFilters" x-cloak>
                <button type="button"
                        @click="resetFilters()"
                        class="aui-btn aui-btn-warning-soft aui-btn-icon-sm"
                        title="{{ __('Cliquer pour supprimer le filtre') }}"
                        aria-label="{{ __('Cliquer pour supprimer le filtre') }}">
                    <i class="fas fa-times"></i>
                </button>

                <template x-if="pinFilterUrl">
                    <button type="button"
                            @click="togglePinFilters()"
                            class="aui-btn aui-btn-icon-sm"
                            :class="isFilterPinned ? 'aui-btn-primary' : 'aui-btn-secondary'"
                            :title="isFilterPinned ? '{{ __('Filtre fixé automatiquement (cliquer pour détacher)') }}' : '{{ __('Fixer ce filtre') }}'"
                            :aria-label="isFilterPinned ? '{{ __('Filtre fixé') }}' : '{{ __('Fixer ce filtre') }}'">
                        <i class="fas fa-thumbtack"></i>
                    </button>
                </template>
            </div>
        </div>

        {{-- Filtres Vue Tableau --}}
        @if(count($resolvedFilters) > 0)
            <div class="mt-3 grid grid-cols-1 gap-2 border-t pt-3 md:grid-cols-4"
                 style="border-color: var(--aui-border);"
                 x-show="viewType === 'table'"
                 x-cloak>
                <div class="relative">
                    <i class="fas fa-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs" style="color: var(--aui-text-muted);"></i>
                    <input type="text"
                           x-model="search"
                           @keydown.enter.prevent="fetchItems()"
                           @keydown.escape="clearSearch()"
                           class="aui-input aui-input-sm pl-8 pr-7"
                           placeholder="{{ __('Core::msg.search') }} ..."
                           autocomplete="off">
                    <button type="button" x-show="search && search.length > 0" x-cloak @click="clearSearch()"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-xs opacity-65 hover:opacity-100"
                            style="color: var(--aui-text-muted);">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                @foreach($resolvedFilters as $filter)
                    <div @aui-select-change="filters['{{ $filter['field'] }}'] = $event.detail.value || ''; applyFilters()">
                        <x-ui.select
                            size="sm"
                            :options="$filter['options'] ?? []"
                            :placeholder="$filter['placeholder'] ?? $filter['field']"
                            searchPlaceholder="{{ __('Filtrer...') }}" />
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Contenu Vue Tableau --}}
    <div x-show="viewType === 'table'" x-cloak>
        @include('PkgWidgets::widgetUtilisateur._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
    </div>

    {{-- Contenu Vue Widgets --}}
    <div x-show="viewType === 'widgets'">
        @include('PkgWidgets::widgetUtilisateur._widgets', ['channelSlug' => $channelSlug])
    </div>

    {{-- Barre d'actions groupées Vue Tableau --}}
    <div class="sticky bottom-3 flex items-center justify-between gap-3 rounded-lg border px-4 py-2.5 text-xs"
         x-show="viewType === 'table' && selectedIds.length > 0"
         x-cloak
         style="z-index: var(--aui-z-sticky); background-color: var(--aui-surface); border-color: var(--aui-brand-soft-border); box-shadow: var(--aui-shadow-md);">
        <span class="font-semibold" style="color: var(--aui-text);">
            <span class="aui-tabular" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}
        </span>
        <div class="flex items-center gap-2">
            @can('destroy-widgetUtilisateur')
                <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-sm" @click="bulkDelete()">
                    <i class="fas fa-trash-alt"></i> {{ __('Core::msg.delete') }}
                </button>
            @endcan
        </div>
    </div>
</div>

@if($includeModals)
    @include('PkgWidgets::widgetUtilisateur._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'users' => $users ?? collect(),
        'widgets' => $widgets ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgWidgets::widgetUtilisateur._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
@endif

@once
<script>
window.initDashboardFreshnessGuard = function (grid, cfg = {}) {
    if (!grid || cfg.isMany) return;

    const checkUrl = cfg.checkUrl || '';
    const refreshStatsUrl = cfg.refreshStatsUrl || '';
    grid.isDashboardStale = false;
    grid.checkingFreshness = false;
    grid.refreshingStats = false;
    grid.isAutoUpdating = false;
    grid.statsUpdatedAt = cfg.statsUpdatedAt || '';
    grid._freshnessTimer = null;
    let lastReturnCheckAt = 0;

    if (typeof grid.fetchItems === 'function') {
        const baseFetchItems = grid.fetchItems.bind(grid);
        grid.fetchItems = async function (...args) {
            try {
                return await baseFetchItems(...args);
            } finally {
                this.isDashboardStale = false;
            }
        };
    }

    grid.refreshDashboardNow = async function () {
        await this.refreshAllStats();
    };

    grid.refreshAllStats = async function (options = {}) {
        const silent = Boolean(options && options.silent);
        if (this.refreshingStats || this.loading) return;
        this.refreshingStats = true;
        try {
            const payload = {};
            if (this.filters && typeof this.filters === 'object') {
                Object.entries(this.filters).forEach(([k, v]) => {
                    if (v !== '' && v !== null && v !== undefined) {
                        payload[k] = v;
                    }
                });
            }
            if (refreshStatsUrl && window.GappUI?.HttpClient) {
                const res = await window.GappUI.HttpClient.post(refreshStatsUrl, payload);
                if (res && res.statsUpdatedAt) {
                    this.statsUpdatedAt = res.statsUpdatedAt;
                }
                this.isDashboardStale = false;
                this.lastVersion = null;
                await this.fetchItems(false);
                if (!silent && window.GappUI?.Notifier) {
                    window.GappUI.Notifier.success((res && res.message) || cfg.refreshSuccessMsg || 'Données actualisées.');
                }
            } else {
                await this.fetchItems(false);
            }
        } catch (e) {
            if (!silent && window.GappUI?.Notifier) {
                window.GappUI.Notifier.error((e && e.message) || cfg.refreshErrorMsg || 'Erreur lors de la mise à jour.');
            }
        } finally {
            this.refreshingStats = false;
        }
    };

    grid.checkDashboardFreshness = async function (options = {}) {
        const autoRefreshOnStale = Boolean(options && options.autoRefreshOnStale);
        if (
            !checkUrl
            || this._stopped
            || this.loading
            || this.refreshingStats
            || this.isAutoUpdating
            || this.checkingFreshness
            || this.viewType !== 'widgets'
            || !this.lastVersion
            || document.hidden
            || !window.GappUI?.HttpClient
        ) {
            return;
        }

        this.checkingFreshness = true;
        let shouldAutoRefresh = false;
        try {
            const res = await window.GappUI.HttpClient.get(checkUrl, {
                _known_version: this.lastVersion,
                view_type: this.viewType,
                search: (this.search || '').trim(),
                sort: this.sort,
                dir: this.dir,
                page: this.page,
                per_page: this.perPage,
                ...(this.filters || {}),
            });
            if (res && res.up_to_date === false) {
                if (autoRefreshOnStale) {
                    shouldAutoRefresh = true;
                } else {
                    this.isDashboardStale = true;
                }
            } else if (res && res.up_to_date === true) {
                this.isDashboardStale = false;
            }
        } catch (_) {
            // Ignorer les erreurs transitoires de vérification
        } finally {
            this.checkingFreshness = false;
        }

        if (shouldAutoRefresh && !this._stopped && !document.hidden && this.viewType === 'widgets') {
            this.isDashboardStale = false;
            this.isAutoUpdating = true;
            if (window.GappUI?.Notifier?.info) {
                window.GappUI.Notifier.info(cfg.autoUpdatingMsg || 'Le tableau de bord est en cours de mise à jour...');
            }
            try {
                await this.fetchItems(false);
            } finally {
                this.isAutoUpdating = false;
            }
        }
    };

    const onReturn = () => {
        if (document.hidden) {
            return;
        }
        const nowTs = Date.now();
        if ((nowTs - lastReturnCheckAt) < 1500) {
            return;
        }
        lastReturnCheckAt = nowTs;
        grid.checkDashboardFreshness({ autoRefreshOnStale: true });
    };

    document.addEventListener('visibilitychange', onReturn);
    window.addEventListener('focus', onReturn);
    grid._freshnessTimer = window.setInterval(() => {
        if (!document.hidden) {
            grid.checkDashboardFreshness({ autoRefreshOnStale: false });
        }
    }, 20000);
};
</script>
@endonce
@endsection
