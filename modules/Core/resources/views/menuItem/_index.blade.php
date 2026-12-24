@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'menuItem';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('Core::Core.name');
    $titre = __('Core::menuItem.plural');
    $menuPermissions = $menuPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'label', 'is_active'];
    $defaultViewType = 'table';

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        [
            'field' => 'role_id',
            'placeholder' => __('PkgAutorisation::role.singular'),
            'options' => ($roles ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->name])->all(),
        ],
        [
            'field' => 'is_active',
            'placeholder' => __('Core::menuItem.is_active'),
            'options' => [
                ['id' => '1', 'label' => __('Actifs')],
                ['id' => '0', 'label' => __('Inactifs')],
            ],
        ],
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
        'dragItemKey' => 'id',
        'urls' => [
            'index' => route('menuItems.index'),
            'show' => route('menuItems.show', ['menuItem' => ':id']),
            'destroy' => route('menuItems.destroy', ['menuItem' => ':id']),
            'bulkDelete' => route('menuItems.bulkDelete'),
            'fieldMeta' => route('menuItems.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('menuItems.patchInline', ['id' => ':id']),
            'dataCalcul' => route('menuItems.dataCalcul'),
            'updateAttributes' => route('menuItems.updateAttributes'),
            'reorder' => route('menuItems.reorder'),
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
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'viewTypes' => [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table']],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $menuPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-bars"
            iconColor="text-info"
            title="{{ $menuItem_title ?? __('Core::menuItem.plural') }}"
            :breadcrumbs="[
                ['label' => $package, 'url' => '#'],
                ['label' => $titre]
            ]"
        />
    @endif

    <section id="{{ $channelSlug }}-crud-table" class="{{ $isMany ? '' : 'content crud-table' }}">
        <div class="{{ $isMany ? '' : 'container-fluid' }}">
            <div class="card card-outline card-info {{ $isMany ? 'mb-0 shadow-none' : '' }}" id="{{ $channelSlug }}-card-crud">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <x-crud-stats-v3 />
                        </div>

                        <div class="col-sm-6">
                            <div class="d-flex flex-wrap align-items-center justify-content-end crud-action" style="gap: 6px;">
                                @if(auth()->user()?->can('create-menuItem') || auth()->user()?->can('edit-menuItem'))
                                    <div class="input-group input-group-sm" style="width: auto;">
                                        <select id="select-action-role-id"
                                                class="form-control form-control-sm"
                                                aria-label="{{ __('PkgAutorisation::role.singular') }}">
                                            <option value="" data-explicit="1">{{ __('Tous les rôles') }}</option>
                                            @foreach(($roles ?? collect()) as $role)
                                                <option value="{{ $role->id }}"
                                                        data-explicit="{{ in_array($role->name, $explicitRoleNames ?? [], true) ? '1' : '0' }}">
                                                    {{ $role->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="input-group-append">
                                            @can('create-menuItem')
                                                <button type="button"
                                                        id="btn-sync-menu-items"
                                                        class="btn btn-sm btn-outline-success"
                                                        title="{{ __('Initialiser les menus par défaut depuis le code (tous les rôles ou le rôle choisi)') }}">
                                                    <i class="fas fa-sync-alt mr-1"></i>{{ __('Initialiser') }}
                                                </button>
                                                <button type="button"
                                                        id="btn-generate-menu-for-role"
                                                        class="btn btn-sm btn-outline-primary"
                                                        title="{{ __('Découvrir les écrans hors modèle depuis les permissions du rôle') }}">
                                                    <i class="fas fa-magic mr-1"></i>{{ __('Découvrir') }}
                                                </button>
                                            @endcan
                                            @can('edit-menuItem')
                                                <button type="button"
                                                        id="btn-reset-menu-for-role"
                                                        class="btn btn-sm btn-outline-warning"
                                                        title="{{ __('Réinitialiser ce rôle à son menu par défaut dans le code') }}">
                                                    <i class="fas fa-undo-alt mr-1"></i>{{ __('Réinitialiser') }}
                                                </button>
                                            @endcan
                                        </div>
                                    </div>
                                @endif

                                @can('create-menuItem')
                                    <a href="{{ route('menuItems.create') }}"
                                       @click.prevent="openCreate()"
                                       data-toggle="tooltip"
                                       title="{{ __('Core::msg.add') }}"
                                       class="btn btn-sm btn-outline-info">
                                        <i class="fas fa-plus"></i>
                                    </a>
                                @endcan

                                @if(!$isMany)
                                    <x-guide-aide-button guide="admin" section="gestion-menus" label="{{ __('Aide') }}" />
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barre de recherche & filtres stateless -->
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="input-group input-group-sm p-0">
                                <input
                                    type="text"
                                    x-model="search"
                                    @keydown.enter.prevent="fetchItems()"
                                    @keydown.escape="clearSearch()"
                                    id="{{ $channelSlug }}-search"
                                    class="form-control crud-search-input"
                                    placeholder="{{ __('Core::msg.search') }} ..."
                                    autocomplete="off"
                                >
                                <div class="input-group-append">
                                    <button
                                        type="button"
                                        x-show="search && search.length > 0"
                                        x-cloak
                                        @click="clearSearch()"
                                        class="btn btn-default"
                                        title="{{ __('Effacer la recherche') }}"
                                    >
                                        <i class="fas fa-times text-muted"></i>
                                    </button>
                                    <button type="button" @click="fetchItems()" class="btn btn-default" title="{{ __('Core::msg.search') }}">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        @foreach($resolvedFilters as $filter)
                            @php
                                $fieldKey = $filter['field'];
                                $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                            @endphp
                            <div class="col-md-2 mb-2 mb-md-0">
                                <select class="form-control form-control-sm select2"
                                        data-gapp-filter="{{ $fieldKey }}"
                                        data-placeholder="{{ $placeholder }}">
                                    <option value=""></option>
                                    @foreach(($filter['options'] ?? []) as $opt)
                                        <option value="{{ $opt['id'] }}" @if(!$isMany && (string) request()->query($fieldKey, '') === (string) $opt['id']) selected @endif>{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                @include('Core::menuItem._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-menuItem')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-menuItem')
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="bulkDelete()">
                                <i class="fas fa-trash-alt mr-1"></i> {{ __('Core::msg.delete') }}
                            </button>
                        @endcan
                    </span>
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
@endif

@if(auth()->user()?->can('create-menuItem') || auth()->user()?->can('edit-menuItem'))
    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const channel = @json($channel);
            const syncUrl = @json(route('menuItems.syncFromCode'), JSON_UNESCAPED_SLASHES);
            const generateUrl = @json(route('menuItems.generateForRole'), JSON_UNESCAPED_SLASHES);
            const resetUrl = @json(route('menuItems.resetForRole'), JSON_UNESCAPED_SLASHES);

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
                    if (window.toastr && data.message) {
                        window.toastr.success(data.message);
                    }
                    window.dispatchEvent(new CustomEvent('gapp:saved', {
                        detail: {
                            entity: 'menuItem',
                            channel,
                            mode: 'sync',
                        },
                    }));
                } catch (err) {
                    if (window.toastr) {
                        window.toastr.error(err?.message || 'Erreur lors de l’opération');
                    } else {
                        alert(err?.message || 'Erreur lors de l’opération');
                    }
                } finally {
                    if (btn) btn.disabled = false;
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                const roleSelect = document.getElementById('select-action-role-id');
                const syncBtn = document.getElementById('btn-sync-menu-items');
                const genBtn = document.getElementById('btn-generate-menu-for-role');
                const resetBtn = document.getElementById('btn-reset-menu-for-role');

                function updateActionButtons() {
                    if (!roleSelect) return;
                    const hasRole = Boolean(roleSelect.value);
                    const selectedOption = roleSelect.options[roleSelect.selectedIndex];
                    const isExplicit = selectedOption?.dataset?.explicit === '1';

                    if (genBtn) genBtn.disabled = !hasRole;
                    if (resetBtn) resetBtn.disabled = !hasRole || !isExplicit;
                }

                if (roleSelect) {
                    roleSelect.addEventListener('change', updateActionButtons);
                    updateActionButtons();
                }

                if (syncBtn) {
                    syncBtn.addEventListener('click', () => {
                        const roleId = roleSelect?.value;
                        const payload = roleId ? { role_id: Number(roleId) } : {};
                        postAction(syncUrl, payload, syncBtn).then(updateActionButtons);
                    });
                }

                if (genBtn && roleSelect) {
                    genBtn.addEventListener('click', () => {
                        const roleId = roleSelect.value;
                        if (!roleId) {
                            if (window.toastr) {
                                window.toastr.warning(@json(__('Veuillez sélectionner un rôle.')));
                            }
                            return;
                        }
                        postAction(generateUrl, { role_id: Number(roleId) }, genBtn).then(updateActionButtons);
                    });
                }

                if (resetBtn && roleSelect) {
                    resetBtn.addEventListener('click', () => {
                        const roleId = roleSelect.value;
                        if (!roleId) {
                            if (window.toastr) {
                                window.toastr.warning(@json(__('Veuillez sélectionner un rôle.')));
                            }
                            return;
                        }
                        const selectedOption = roleSelect.options[roleSelect.selectedIndex];
                        if (selectedOption?.dataset?.explicit !== '1') {
                            if (window.toastr) {
                                window.toastr.warning(@json(__('Ce rôle ne possède pas de menu par défaut dans MenuRegistry.')));
                            }
                            return;
                        }
                        if (!window.confirm(@json(__('Confirmer la réinitialisation du menu de ce rôle vers le modèle par défaut ? Les ajouts hors modèle seront désactivés.')))) {
                            return;
                        }
                        postAction(resetUrl, { role_id: Number(roleId) }, resetBtn).then(updateActionButtons);
                    });
                }
            });
        })();
    </script>
@endif
