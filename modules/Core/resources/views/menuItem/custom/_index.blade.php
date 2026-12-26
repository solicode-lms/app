@extends('Core::menuItem._index')

@section('menuItem-index')
@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'menuItem';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('Core::Core.name');
    $titre = __('Core::menuItem.singular');
    $menuItemPermissions = $menuItemPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'role_id', 'label', 'parent_id', 'icon', 'route_name', 'permission_name', 'is_active'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        ...(!$isMany ? [[
            'field' => 'role_id',
            'placeholder' => __('PkgAutorisation::role.singular'),
            'options' => ($roles ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->name])->all(),
        ]] : []),
        [
            'field' => 'is_active',
            'placeholder' => __('Core::menuItem.is_active'),
            'options' => [
                ['id' => '1', 'label' => __('Actifs')],
                ['id' => '0', 'label' => __('Inactifs')],
            ],
        ],
        ...(!$isMany ? [[
            'field' => 'sys_module_id',
            'placeholder' => __('Core::sysModule.singular'),
            'options' => ($sysModules ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->name, 'color' => $item->sysColor?->hex])->all(),
        ]] : []),
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'menuItem',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'dragItemKey' => $dragItemKey ?? 'id',
        'urls' => [
            'index' => route('menuItems.index'),
            'show' => route('menuItems.show', ['menuItem' => ':id']),
            'destroy' => route('menuItems.destroy', ['menuItem' => ':id']),
            'bulkDelete' => route('menuItems.bulkDelete'),
            'fieldMeta' => route('menuItems.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('menuItems.patchInline', ['id' => ':id']),
            'dataCalcul' => route('menuItems.dataCalcul'),
            'updateAttributes' => route('menuItems.updateAttributes'),
            'reorder' => $reorderUrl ?? route('menuItems.reorder'),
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
        'viewTypes' => $viewTypes ?? [
            ['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'],
            ['type' => 'widgets', 'label' => __('Vue Widgets'), 'icon' => 'fas fa-th-large'],
        ],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $menuItemPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-ui.crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-bars"
            title="{{ $menuItem_title ?? __('Core::menuItem.plural') }}"
            :breadcrumbs="[
                ['label' => $package, 'url' => '#'],
                ['label' => $titre]
            ]"
        />
    @endif

    <section id="{{ $channelSlug }}-crud-table" class="{{ $isMany ? '' : 'crud-table' }}">
        <div class="aui-card {{ $isMany ? 'shadow-none' : '' }}" id="{{ $channelSlug }}-card-crud">
            {{-- En-tête : Stats + Actions métier par rôle --}}
            <div class="aui-card-header flex-wrap gap-3">
                <div class="min-w-0 flex-1">
                    <x-ui.crud-stats />
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2 crud-action">
                    @if(!$isMany && (auth()->user()?->can('create-menuItem') || auth()->user()?->can('edit-menuItem')))
                        <div class="flex flex-wrap items-center gap-1.5 rounded-lg border p-1"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                            <select id="select-action-role-id"
                                    class="aui-select aui-select-sm w-auto min-w-[150px]"
                                    aria-label="{{ __('PkgAutorisation::role.singular') }}">
                                <option value="" data-explicit="1">{{ __('Tous les rôles') }}</option>
                                @foreach(($roles ?? collect()) as $role)
                                    <option value="{{ $role->id }}"
                                            data-explicit="{{ in_array($role->name, $explicitRoleNames ?? [], true) ? '1' : '0' }}">
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>

                            @can('create-menuItem')
                                <button type="button"
                                        id="btn-update-role-menus"
                                        class="aui-btn aui-btn-soft aui-btn-sm"
                                        title="{{ __('Mettre à jour la liste des écrans autorisés sans effacer vos choix') }}">
                                    <i class="fas fa-sync-alt"></i>
                                    <span>{{ __('Mettre à jour les écrans') }}</span>
                                </button>
                            @endcan
                            @can('edit-menuItem')
                                <button type="button"
                                        id="btn-reset-menu-for-role"
                                        class="aui-btn aui-btn-secondary aui-btn-sm"
                                        title="{{ __('Annuler vos personnalisations et rétablir le menu prévu par défaut') }}">
                                    <i class="fas fa-undo-alt" style="color: var(--aui-status-warning-text);"></i>
                                    <span>{{ __("Rétablir le menu d'origine") }}</span>
                                </button>
                            @endcan
                        </div>
                    @endif

                    @can('create-menuItem')
                        <a href="{{ route('menuItems.create') }}"
                           @click.prevent="openCreate()"
                           title="{{ __('Core::msg.add') }}"
                           class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i>
                            <span>{{ __('Core::msg.add') }}</span>
                        </a>
                    @endcan

                    @if(!$isMany)
                        <template x-if="viewTypes.length > 1">
                            <div class="aui-segmented" role="group" aria-label="{{ __('Mode d\'affichage') }}">
                                <template x-for="vt in viewTypes" :key="vt.type">
                                    <button type="button"
                                            class="aui-segmented-btn"
                                            :class="{ 'is-active': viewType === vt.type }"
                                            :aria-pressed="viewType === vt.type ? 'true' : 'false'"
                                            :title="vt.label"
                                            @click="setViewType(vt.type)">
                                        <i :class="vt.icon"></i>
                                        <span class="hidden sm:inline" x-text="vt.label.replace(/^Vue\s+/i, '')"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                    @endif
                </div>
            </div>

            {{-- Barre de recherche & filtres dynamiques stateless --}}
            <div class="border-b px-4 py-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="grid grid-cols-1 items-center gap-2.5 md:grid-cols-12">
                    <div class="md:col-span-4">
                        <div class="relative flex items-center">
                            <span class="pointer-events-none absolute left-2.5 text-xs" style="color: var(--aui-text-muted);">
                                <i class="fas fa-search"></i>
                            </span>
                            <input
                                type="text"
                                x-model="search"
                                @keydown.enter.prevent="fetchItems()"
                                @keydown.escape="clearSearch()"
                                id="{{ $channelSlug }}-search"
                                class="aui-input aui-input-sm crud-search-input pl-8 pr-8"
                                placeholder="{{ __('Core::msg.search') }} ..."
                                autocomplete="off"
                            >
                            <button
                                type="button"
                                x-show="search && search.length > 0"
                                x-cloak
                                @click="clearSearch()"
                                class="absolute right-2 flex h-5 w-5 items-center justify-center rounded text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                style="color: var(--aui-text-muted);"
                                title="{{ __('Effacer la recherche') }}"
                            >
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    @foreach($resolvedFilters as $filter)
                        @php
                            $fieldKey = $filter['field'];
                            $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                            $hasColorOptions = collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                        @endphp
                        <div class="md:col-span-2">
                            <select class="aui-select aui-select-sm select2{{ $hasColorOptions ? ' select2Color' : '' }}"
                                    data-gapp-filter="{{ $fieldKey }}"
                                    data-placeholder="{{ $placeholder }}">
                                <option value=""></option>
                                @foreach(($filter['options'] ?? []) as $opt)
                                    <option value="{{ $opt['id'] }}"@if(!empty($opt['color'])) data-color="{{ $opt['color'] }}"@endif @if(!$isMany && (string) request()->query($fieldKey, '') === (string) $opt['id']) selected @endif>{{ $opt['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>

            <div x-show="viewType === 'table'">
                @include('Core::menuItem._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
            </div>

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('Core::menuItem._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
            </div>

            {{-- Barre d'actions groupées (sticky au scroll) --}}
            <div class="crud-bulk-action aui-bulk-bar"
                 :class="selectedIds.length > 0 ? 'flex' : 'hidden'">
                <div class="flex items-center gap-2">
                    <span class="bulk-selected-count-container aui-badge aui-badge-brand aui-tabular font-semibold">
                        <span class="bulk-selected-count" x-text="selectedIds.length"></span>
                        <span>{{ __('élément(s) sélectionné(s)') }}</span>
                    </span>
                    <button type="button"
                            class="aui-btn aui-btn-ghost aui-btn-xs"
                            @click="selectedIds = []"
                            title="{{ __('Tout désélectionner') }}">
                        <i class="fas fa-times"></i>
                        <span>{{ __('Désélectionner') }}</span>
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    @can('edit-menuItem')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-menuItem')
                        <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-sm" @click="bulkDelete()">
                            <i class="fas fa-trash-alt"></i>
                            <span>{{ __('Core::msg.delete') }}</span>
                        </button>
                    @endcan
                </div>
            </div>
        </div>
    </section>
</div>

@if($includeModals)
    @include('Core::menuItem._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'roles' => $roles ?? collect(),
        'parents' => $parents ?? collect(),
        'sysModules' => $sysModules ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('Core::menuItem._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
    @include('Core::menuItem._fields', [
        'channel' => 'menuItem.menuItems',
        'modalIdPrefix' => 'menuItem-menuItems',
        'lockedFields' => ['parent_id'],
        'editableFields' => [],
        'parents' => $parents ?? collect(),
        'roles' => $roles ?? collect(),
        'sysModules' => $sysModules ?? collect(),
    ])
    @include('Core::menuItem._show', [
        'channel' => 'menuItem.menuItems',
        'modalIdPrefix' => 'menuItem-menuItems',
    ])
@endif

@if(!$isMany && (auth()->user()?->can('create-menuItem') || auth()->user()?->can('edit-menuItem')))
    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const channel = @json($channel);
            const syncUrl = @json(route('menuItems.syncFromCode'), JSON_UNESCAPED_SLASHES);
            const generateUrl = @json(route('menuItems.generateForRole'), JSON_UNESCAPED_SLASHES);
            const resetUrl = @json(route('menuItems.resetForRole'), JSON_UNESCAPED_SLASHES);

            function notify(type, message) {
                if (!message) return;
                if (window.GappUI?.Notifier && typeof window.GappUI.Notifier[type] === 'function') {
                    window.GappUI.Notifier[type](message);
                    return;
                }
                const store = window.Alpine?.store?.('activeUi');
                if (store && typeof store.notify === 'function') {
                    store.notify({ type: type === 'error' ? 'danger' : type, message });
                    return;
                }
                if (window.toastr && typeof window.toastr[type] === 'function') {
                    window.toastr[type](message);
                } else if (type === 'error') {
                    window.alert(message);
                }
            }

            async function postAction(url, body, btn) {
                if (btn) btn.disabled = true;
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(body || {}),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        throw new Error(data.message || 'Erreur lors de l’opération');
                    }
                    if (data.message) {
                        notify('success', data.message);
                    }
                    window.dispatchEvent(new CustomEvent('gapp:saved', {
                        detail: {
                            entity: 'menuItem',
                            channel,
                            mode: 'sync',
                        },
                    }));
                } catch (err) {
                    notify('error', err?.message || 'Erreur lors de l’opération');
                } finally {
                    if (btn) btn.disabled = false;
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                const roleSelect = document.getElementById('select-action-role-id');
                const updateBtn = document.getElementById('btn-update-role-menus');
                const resetBtn = document.getElementById('btn-reset-menu-for-role');

                function updateActionButtons() {
                    if (!roleSelect) return;
                    const hasRole = Boolean(roleSelect.value);
                    const selectedOption = roleSelect.options[roleSelect.selectedIndex];
                    const isExplicit = selectedOption?.dataset?.explicit === '1';

                    if (updateBtn) updateBtn.disabled = false;
                    if (resetBtn) resetBtn.disabled = !hasRole || !isExplicit;
                }

                if (roleSelect) {
                    roleSelect.addEventListener('change', updateActionButtons);
                    updateActionButtons();
                }

                if (updateBtn) {
                    updateBtn.addEventListener('click', () => {
                        const roleId = roleSelect?.value;
                        if (roleId) {
                            postAction(generateUrl, { role_id: Number(roleId) }, updateBtn).then(updateActionButtons);
                            return;
                        }
                        postAction(syncUrl, {}, updateBtn).then(updateActionButtons);
                    });
                }

                if (resetBtn && roleSelect) {
                    resetBtn.addEventListener('click', () => {
                        const roleId = roleSelect.value;
                        if (!roleId) {
                            notify('warning', @json(__('Veuillez sélectionner un rôle.')));
                            return;
                        }
                        const selectedOption = roleSelect.options[roleSelect.selectedIndex];
                        if (selectedOption?.dataset?.explicit !== '1') {
                            notify('warning', @json(__("Ce rôle ne dispose pas d'un menu prévu par défaut.")));
                            return;
                        }
                        if (!window.confirm(@json(__('Annuler vos modifications personnelles sur ce rôle et rétablir le menu prévu par défaut ?')))) {
                            return;
                        }
                        postAction(resetUrl, { role_id: Number(roleId) }, resetBtn).then(updateActionButtons);
                    });
                }
            });
        })();
    </script>
@endif
@endsection
