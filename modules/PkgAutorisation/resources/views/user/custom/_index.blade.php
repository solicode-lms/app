@extends('PkgAutorisation::user._index')

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'user';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgAutorisation::PkgAutorisation.name');
    $titre = __('PkgAutorisation::user.singular');
    $userPermissions = $userPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['name', 'email'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [];
    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'user',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('users.index'),
            'show' => route('users.show', ['user' => ':id']),
            'destroy' => route('users.destroy', ['user' => ':id']),
            'bulkDelete' => route('users.bulkDelete'),
            'fieldMeta' => route('users.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('users.patchInline', ['id' => ':id']),
            'dataCalcul' => route('users.dataCalcul'),
            'updateAttributes' => route('users.updateAttributes'),
            'notifications' => route('notifications.getUserNotifications'),
        ],
        'defaultSort' => 'updated_at',
        'defaultDir' => 'desc',
        'perPage' => $isMany ? 10 : ($initialMeta['per_page'] ?? 25),
        'initialData' => $isMany ? [] : ($initialData ?? []),
        'initialMeta' => $isMany
            ? ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => 0, 'to' => 0]
            : ($initialMeta ?? []),
        'initialStats' => $isMany ? [] : ($initialStats ?? []),
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'viewTypes' => $viewTypes ?? [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table']],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $userPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];

    if (!empty($contextKey) || isset($user_scope)) {
        $v1Scope = $scope ?? ($user_scope ?? []);
        $channel = 'user-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($user_editableFields ?? []);
        $roles = $roles ?? ($user_relationData['roles'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $users_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($users_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($users_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($users_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $user_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $user_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $user_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $user_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $users_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp

@section('user-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-user"
            iconColor="text-info"
            title="{{ $user_title ?? __('PkgAutorisation::user.plural') }}"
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
                        <div class="col-sm-8">
                            <x-crud-stats-v3 />
                        </div>

                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="actions d-flex align-items-center justify-content-end crud-action">
                                    @can('create-user')
                                        <a href="{{ route('users.create') }}"
                                           @click.prevent="openCreate()"
                                           data-toggle="tooltip"
                                           title="{{ __('Core::msg.add') }}"
                                           class="btn btn-sm btn-outline-info mr-2">
                                            <i class="fas fa-plus"></i>
                                            @if($isMany)
                                                <span class="ml-1">{{ __('Core::msg.add') }}</span>
                                            @endif
                                        </a>
                                    @endcan

                                    @if(!$isMany)
                                        @canany(['import-user', 'export-user'])
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="{{ $channelSlug }}-exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $channelSlug }}-exportDropdown">
                                                    @can('export-user')
                                                        <a class="dropdown-item" href="{{ route('users.export', ['format' => 'xlsx']) }}">
                                                            <i class="fas fa-file-excel mr-1"></i> {{ __('Exporter') }} (XLSX)
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('users.export', ['format' => 'csv']) }}">
                                                            <i class="fas fa-file-csv mr-1"></i> {{ __('Exporter') }} (CSV)
                                                        </a>
                                                    @endcan
                                                    @can('import-user')
                                                        <form class="dropdown-item mb-0" action="{{ route('users.import') }}" method="post" enctype="multipart/form-data" id="{{ $channelSlug }}-importForm">
                                                            @csrf
                                                            <label for="{{ $channelSlug }}-uploadImport" class="mb-0" style="cursor: pointer;">
                                                                <i class="fas fa-file-upload mr-1"></i> {{ __('Importer') }}
                                                            </label>
                                                            <input type="file" id="{{ $channelSlug }}-uploadImport" name="file" style="display:none;" onchange="document.getElementById('{{ $channelSlug }}-importForm').submit()" />
                                                        </form>
                                                    @endcan
                                                </div>
                                            </div>
                                        @endcanany

                                        <template x-if="viewTypes.length > 1">
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i :class="(viewTypes.find(v => v.type === viewType)?.icon) || 'fas fa-table'"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <template x-for="vt in viewTypes" :key="vt.type">
                                                        <button type="button"
                                                                class="dropdown-item"
                                                                :class="{ 'active': viewType === vt.type }"
                                                                @click="setViewType(vt.type)">
                                                            <i :class="vt.icon + ' mr-2'"></i>
                                                            <span x-text="vt.label"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barre de recherche & filtres dynamiques stateless (Select2) -->
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="{{ count($resolvedFilters) > 0 ? ($isMany ? 'col-md-5 mb-2 mb-md-0' : 'col-md-4 mb-2 mb-md-0') : 'col-md-6 mx-auto' }}">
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
                                $colClass = $isMany ? 'col-md-3 mb-2 mb-md-0' : 'col-md-3 mb-2 mb-md-0';
                                $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                                $hasColorOptions = collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                            @endphp
                            <div class="{{ $colClass }}">
                                <select class="form-control form-control-sm select2{{ $hasColorOptions ? ' select2Color' : '' }}"
                                        data-gapp-filter="{{ $fieldKey }}"
                                        data-placeholder="{{ $placeholder }}"
                                        @if(!empty($filter['targetDynamicDropdown']))
                                            data-target-dropdown="{{ $filter['targetDynamicDropdown'] }}"
                                            data-target-api-url="{{ $filter['targetDynamicDropdownApiUrl'] ?? '' }}"
                                            data-target-filter="{{ $filter['targetDynamicDropdownFilter'] ?? $fieldKey }}"
                                        @endif>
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
                    @include('PkgAutorisation::user._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug, 'channel' => $channel])
                </div>

                <div x-show="viewType === 'widgets'" x-cloak>
                    @include('PkgAutorisation::user._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-user')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-user')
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
    @include('PkgAutorisation::user._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'roles' => $roles ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgAutorisation::user._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées du sous-CRUD Formateur V3 (nœuds iziModal frères de niveau racine) --}}
    @include('PkgFormation::formateur._fields', [
        'channel' => 'user.formateurs',
        'modalIdPrefix' => 'user-formateurs',
        'lockedFields' => ['user_id'],
        'users' => $users ?? collect(),
        'specialites' => $specialites ?? collect(),
        'groupes' => $groupes ?? collect(),
    ])
    @include('PkgFormation::formateur._show', [
        'channel' => 'user.formateurs',
        'modalIdPrefix' => 'user-formateurs',
    ])
@endif

@if(!$isMany)
    {{-- Modale Root : Lien temporaire à usage unique (20 s) --}}
    <div class="modal fade" id="user-impersonation-modal" tabindex="-1" role="dialog" aria-labelledby="user-impersonation-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="user-impersonation-modal-title">
                        <i class="fas fa-user-secret mr-2"></i>{{ __('Lien temporaire d’assistance (20 s)') }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Fermer') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2 small text-muted">
                        {{ __('Compte cible :') }}
                        <strong id="user-impersonation-target-name">—</strong>
                        (<span id="user-impersonation-target-email">—</span>)
                    </p>

                    <div id="user-impersonation-loading" class="text-center py-3 d-none">
                        <i class="fas fa-spinner fa-spin mr-2"></i>{{ __('Génération du lien sécurisé...') }}
                    </div>

                    <div id="user-impersonation-error" class="alert alert-danger small d-none"></div>

                    <div id="user-impersonation-content" class="d-none">
                        <div class="input-group input-group-sm mb-2">
                            <input type="text"
                                   id="user-impersonation-url"
                                   class="form-control font-weight-bold"
                                   readonly
                                   value="">
                            <div class="input-group-append">
                                <button type="button" id="user-impersonation-copy-btn" class="btn btn-info">
                                    <i class="fas fa-copy mr-1"></i>{{ __('Copier') }}
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3 small">
                            <span>
                                {{ __('Expiration :') }}
                                <span id="user-impersonation-countdown" class="badge badge-warning">20 s</span>
                            </span>
                            <span id="user-impersonation-copy-feedback" class="text-success font-weight-bold d-none">
                                <i class="fas fa-check mr-1"></i>{{ __('Lien copié') }}
                            </span>
                        </div>

                        <div class="alert alert-info py-2 px-3 small mb-0">
                            <i class="fas fa-user-shield mr-1"></i>
                            {{ __('Usage unique. Ouvrez ce lien dans une fenêtre de navigation privée pour ne pas remplacer votre session Root actuelle.') }}
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" id="user-impersonation-regenerate-btn" class="btn btn-sm btn-outline-warning">
                        <i class="fas fa-sync-alt mr-1"></i>{{ __('Régénérer (20 s)') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">
                        {{ __('Fermer') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    (function () {
        if (window.__userCustomActionsInit) return;
        window.__userCustomActionsInit = true;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const initPasswordUrlTemplate = @json(route('users.initPassword', ['id' => ':id']));
        const impersonationUrlTemplate = @json(route('users.impersonationLink', ['id' => ':id']));

        // 1) Action AJAX initPassword
        window.addEventListener('user:init-password', async (event) => {
            const user = event.detail?.user;
            const channel = event.detail?.channel || 'user';
            if (!user?.id) return;

            let confirmed = false;
            if (window.Swal) {
                const res = await window.Swal.fire({
                    title: 'Réinitialiser le mot de passe ?',
                    text: `Le mot de passe de ${user.name || user.email} sera réinitialisé à "12345678".`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Réinitialiser',
                    cancelButtonText: 'Annuler',
                    reverseButtons: true,
                });
                confirmed = Boolean(res.isConfirmed);
            } else {
                confirmed = window.confirm(`Réinitialiser le mot de passe de ${user.name || user.email} à "12345678" ?`);
            }

            if (!confirmed) return;

            try {
                const response = await fetch(initPasswordUrlTemplate.replace(':id', user.id), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload.message || 'Erreur lors de la réinitialisation.');
                }

                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: { entity: 'user', channel },
                }));

                if (window.Swal) {
                    window.Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: payload.message || 'Mot de passe réinitialisé avec succès.',
                        showConfirmButton: false,
                        timer: 3200,
                    });
                }
            } catch (err) {
                if (window.Swal) {
                    window.Swal.fire({ icon: 'error', title: 'Erreur', text: err.message });
                } else {
                    window.alert(err.message);
                }
            }
        });

        // 2) Modale Lien temporaire Root (20 s)
        let currentTargetUser = null;
        let countdownTimer = null;

        function stopCountdown() {
            if (countdownTimer) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }
        }

        function startCountdown(seconds) {
            stopCountdown();
            let remaining = Math.max(0, Number(seconds) || 20);
            const badge = document.getElementById('user-impersonation-countdown');
            const urlInput = document.getElementById('user-impersonation-url');

            const render = () => {
                if (!badge) return;
                if (remaining > 0) {
                    badge.className = remaining <= 5 ? 'badge badge-danger' : 'badge badge-warning';
                    badge.textContent = `${remaining} s`;
                } else {
                    badge.className = 'badge badge-danger';
                    badge.textContent = 'Expiré (0 s)';
                    if (urlInput) {
                        urlInput.value = '';
                    }
                    stopCountdown();
                }
            };

            render();
            countdownTimer = setInterval(() => {
                remaining -= 1;
                render();
            }, 1000);
        }

        async function generateLinkFor(user) {
            const loadingEl = document.getElementById('user-impersonation-loading');
            const errorEl = document.getElementById('user-impersonation-error');
            const contentEl = document.getElementById('user-impersonation-content');
            const urlInput = document.getElementById('user-impersonation-url');
            const copyFeedback = document.getElementById('user-impersonation-copy-feedback');

            stopCountdown();
            if (copyFeedback) copyFeedback.classList.add('d-none');
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.classList.add('d-none');
            }
            if (contentEl) contentEl.classList.add('d-none');
            if (loadingEl) loadingEl.classList.remove('d-none');

            try {
                const response = await fetch(impersonationUrlTemplate.replace(':id', user.id), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({}),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || !payload?.data?.url) {
                    throw new Error(payload?.message || 'Impossible de générer le lien temporaire.');
                }

                if (urlInput) urlInput.value = payload.data.url;
                if (contentEl) contentEl.classList.remove('d-none');
                startCountdown(payload.data.expires_in || 20);
            } catch (err) {
                if (errorEl) {
                    errorEl.textContent = err.message;
                    errorEl.classList.remove('d-none');
                }
            } finally {
                if (loadingEl) loadingEl.classList.add('d-none');
            }
        }

        window.addEventListener('user:open-impersonation', (event) => {
            const user = event.detail?.user;
            if (!user?.id) return;

            currentTargetUser = user;
            const nameEl = document.getElementById('user-impersonation-target-name');
            const emailEl = document.getElementById('user-impersonation-target-email');
            if (nameEl) nameEl.textContent = user.name || `#${user.id}`;
            if (emailEl) emailEl.textContent = user.email || '';

            if (window.jQuery && window.jQuery.fn.modal) {
                window.jQuery('#user-impersonation-modal').modal('show');
            }

            generateLinkFor(user);
        });

        document.getElementById('user-impersonation-copy-btn')?.addEventListener('click', async () => {
            const urlInput = document.getElementById('user-impersonation-url');
            const copyFeedback = document.getElementById('user-impersonation-copy-feedback');
            if (!urlInput || !urlInput.value) return;

            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(urlInput.value);
                } else {
                    urlInput.select();
                    document.execCommand('copy');
                }
                if (copyFeedback) copyFeedback.classList.remove('d-none');
            } catch (_) {
                urlInput.select();
            }
        });

        document.getElementById('user-impersonation-regenerate-btn')?.addEventListener('click', () => {
            if (currentTargetUser) {
                generateLinkFor(currentTargetUser);
            }
        });

        if (window.jQuery) {
            window.jQuery('#user-impersonation-modal').on('hidden.bs.modal', stopCountdown);
        }
    })();
    </script>
    @endpush
@endif
@endsection
