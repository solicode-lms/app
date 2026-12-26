@php
    $channel = $channel ?? 'role';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'role',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'role.menuItems',
                'foreignKey' => 'role_id',
                'tab' => 'menuItems',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAutorisation::role.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAutorisation::role.singular'),
        'bulkTitlePrefix' => __('PkgAutorisation::role.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'role_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'guard_name' => 'web',
            'users' => [],
            'features' => [],
        ],
        'urls' => [
            'store' => route('roles.store'),
            'update' => route('roles.update', ['role' => ':id']),
            'show' => route('roles.show', ['role' => ':id']),
            'bulkUpdate' => route('roles.bulkUpdate'),
            'dataCalcul' => route('roles.dataCalcul'),
        ],
    ];
@endphp

@section('role-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAutorisation::role.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes dès que l'entité existe (mode Édition) --}}
        <div class="shrink-0 border-b px-5"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
             x-show="mode === 'edit'"
             x-cloak>
            <div class="aui-tabs border-b-0">
                <button type="button"
                        class="aui-tab"
                        :class="{ 'is-active': activeTab === 'main' }"
                        @click="activeTab = 'main'">
                    <i class="fas fa-id-badge"></i>
                    <span>{{ __('PkgAutorisation::role.singular') }}</span>
                </button>
                <button type="button"
                        class="aui-tab"
                        :class="{ 'is-active': activeTab === 'menuItems' }"
                        @click="activeTab = 'menuItems'">
                    <i class="fas fa-bars"></i>
                    <span>{{ __('Core::menuItem.plural') }}</span>
                </button>
            </div>
        </div>

        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
            <div x-show="activeTab === 'main'">
                <form id="{{ $modalIdPrefix }}-form"
                      class="crud-form custom-form space-y-4"
                      @submit.prevent="submit()"
                      novalidate>
                    <div x-show="generalError"
                         x-cloak
                         class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                         style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                        <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
                        <span x-text="generalError"></span>
                    </div>

                    <div x-show="mode === 'bulk'"
                         x-cloak
                         class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                         style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                        <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                        <span>{{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}</span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <div class="md:col-span-6" x-show="canEditField('name')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="name"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_name"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_name" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgAutorisation::role.name')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <input
                                id="{{ $modalIdPrefix }}_name"
                                name="name"
                                type="text"
                                class="aui-input"
                                :class="{ 'aui-input-error': errors.name }"
                                :required="mode !== 'bulk'"
                                :readonly="isReadOnly('name')"
                                :disabled="isLocked('name')"
                                placeholder="{{ __('PkgAutorisation::role.name') }}"
                                x-model="form.name"
                                @input="markBulkField('name')"
                            >
                            <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('guard_name')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="guard_name"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_guard_name"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_guard_name" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgAutorisation::role.guard_name')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <input
                                id="{{ $modalIdPrefix }}_guard_name"
                                name="guard_name"
                                type="text"
                                class="aui-input"
                                :class="{ 'aui-input-error': errors.guard_name }"
                                :required="mode !== 'bulk'"
                                :readonly="isReadOnly('guard_name')"
                                :disabled="isLocked('guard_name')"
                                placeholder="{{ __('PkgAutorisation::role.guard_name') }}"
                                x-model="form.guard_name"
                                @input="markBulkField('guard_name')"
                            >
                            <p class="aui-error" x-show="errors.guard_name" x-text="errors.guard_name?.[0]"></p>
                        </div>

                        <div class="md:col-span-12" x-show="canEditField('users')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="users"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_users"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_users" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgAutorisation::user.plural')) }}</span>
                                </label>
                            </div>
                            <select
                                id="{{ $modalIdPrefix }}_users"
                                name="users[]"
                                class="aui-select select2"
                                :class="{ 'aui-input-error': errors.users }"
                                :disabled="isLocked('users') || isReadOnly('users')"
                                multiple="multiple"
                            >
                                @foreach(($users ?? collect()) as $user)
                                    <option value="{{ $user->id }}">
                                        {{ $user->name }} ({{ $user->email }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="aui-error" x-show="errors.users" x-text="errors.users?.[0]"></p>
                        </div>

                        <div class="md:col-span-12 space-y-2.5" x-show="canEditField('features') && mode !== 'bulk'">
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3.5 py-2.5 text-xs"
                                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                 x-show="mode === 'edit' && entityId"
                                 x-cloak>
                                <span class="flex items-center gap-2" style="color: var(--aui-text-secondary);">
                                    <i class="fas fa-shield-alt" style="color: var(--aui-brand);"></i>
                                    <span>{{ __('Droits partiels, lecture seule ou permissions atomiques') }}</span>
                                </span>
                                <a :href="'{{ route('roles.permissionsMatrix') }}?role_id=' + entityId"
                                   class="aui-btn aui-btn-soft aui-btn-xs whitespace-nowrap">
                                    <i class="fas fa-external-link-alt"></i>
                                    <span>{{ __('Ouvrir dans la matrice avancée par acteur') }}</span>
                                </a>
                            </div>

                            <label class="aui-label">
                                {{ ucfirst(__('Core::feature.plural')) }}
                            </label>

                            <div id="{{ $modalIdPrefix }}-features-list"
                                 class="features-list space-y-2"
                                 x-data="{
                                     openModuleIds: [],
                                     toggleModule(id) {
                                         if (this.openModuleIds.includes(id)) {
                                             this.openModuleIds = this.openModuleIds.filter(item => item !== id);
                                         } else {
                                             this.openModuleIds = [...this.openModuleIds, id];
                                         }
                                     },
                                     isModuleOpen(id) {
                                         return this.openModuleIds.includes(id);
                                     },
                                     isModuleChecked(ids) {
                                         if (!Array.isArray(ids) || ids.length === 0 || !Array.isArray(form.features)) {
                                             return false;
                                         }
                                         const selected = new Set(form.features.map(Number));
                                         return ids.every(id => selected.has(Number(id)));
                                     },
                                     moduleSelectedCount(ids) {
                                         if (!Array.isArray(ids) || !Array.isArray(form.features)) {
                                             return 0;
                                         }
                                         const selected = new Set(form.features.map(Number));
                                         return ids.filter(id => selected.has(Number(id))).length;
                                     },
                                     toggleModuleFeatures(ids) {
                                         const current = Array.isArray(form.features) ? form.features.map(Number) : [];
                                         const targetIds = ids.map(Number);
                                         if (this.isModuleChecked(targetIds)) {
                                             form.features = current.filter(id => !targetIds.includes(id));
                                         } else {
                                             form.features = [...new Set([...current, ...targetIds])];
                                         }
                                     }
                                 }">
                                @foreach(($sysModules ?? collect()) as $sysModule)
                                    @php
                                        $moduleFeatureIds = $sysModule->featureDomains
                                            ->flatMap(static fn ($domain) => $domain->features)
                                            ->pluck('id')
                                            ->map(static fn ($id) => (int) $id)
                                            ->unique()
                                            ->values()
                                            ->all();
                                    @endphp
                                    @continue(empty($moduleFeatureIds))
                                    <div class="overflow-hidden rounded-lg border"
                                         style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                        <div class="flex cursor-pointer items-center justify-between gap-2 px-3.5 py-2.5 transition-colors hover:bg-[var(--aui-surface-hover)]"
                                             @click="toggleModule({{ $sysModule->id }})">
                                            <div class="flex items-center gap-2">
                                                <i class="fas text-xs"
                                                   style="color: var(--aui-text-muted);"
                                                   :class="isModuleOpen({{ $sysModule->id }}) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                                <strong class="text-sm font-semibold" style="color: var(--aui-text);">{{ $sysModule->name }}</strong>
                                                <span class="aui-badge aui-badge-brand aui-tabular"
                                                      x-text="moduleSelectedCount(@json($moduleFeatureIds)) + ' / {{ count($moduleFeatureIds) }}'"></span>
                                            </div>
                                            <button type="button"
                                                    class="aui-btn aui-btn-soft aui-btn-xs"
                                                    @click.stop="toggleModuleFeatures(@json($moduleFeatureIds))">
                                                <span x-text="isModuleChecked(@json($moduleFeatureIds)) ? '{{ __('Tout décocher') }}' : '{{ __('Tout cocher') }}'"></span>
                                            </button>
                                        </div>

                                        <div class="space-y-3 border-t px-3.5 py-3"
                                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                             x-show="isModuleOpen({{ $sysModule->id }})"
                                             x-cloak>
                                            @foreach($sysModule->featureDomains as $featureDomain)
                                                @continue($featureDomain->features->isEmpty())
                                                <div class="space-y-2">
                                                    <h6 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-secondary);">
                                                        {{ $featureDomain->name }}
                                                    </h6>
                                                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                                                        @foreach($featureDomain->features as $feature)
                                                            <label for="{{ $modalIdPrefix }}_feature_{{ $feature->id }}"
                                                                   class="flex cursor-pointer items-start gap-2 rounded-md border px-2.5 py-1.5 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                                                   style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text);">
                                                                <input
                                                                    type="checkbox"
                                                                    class="aui-checkbox mt-0.5 shrink-0"
                                                                    id="{{ $modalIdPrefix }}_feature_{{ $feature->id }}"
                                                                    value="{{ $feature->id }}"
                                                                    x-model.number="form.features"
                                                                >
                                                                <span class="min-w-0">
                                                                    <span class="font-medium">{{ $feature->name }}</span>
                                                                    @if($feature->description)
                                                                        <span class="block text-[11px]" style="color: var(--aui-text-muted);">{{ $feature->description }}</span>
                                                                    @endif
                                                                </span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <p class="aui-error" x-show="errors.features" x-text="errors.features?.[0]"></p>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
            <div x-show="mode === 'edit' && activeTab === 'menuItems'" x-cloak>
                @include('Core::menuItem._index', [
                    'isMany' => true,
                    'channel' => 'role.menuItems',
                    'modalIdPrefix' => 'role-menuItems',
                    'includeModals' => false,
                    'lockedFields' => ['role_id'],
                    'parents' => $parents ?? collect(),
                    'roles' => $roles ?? collect(),
                    'sysModules' => $sysModules ?? collect(),
                    'menuItemPermissions' => $menuItemPermissions ?? ($permissions ?? []),
                ])
            </div>
        </div>

        <div class="aui-modal-footer justify-between" x-show="activeTab === 'main'">
            <span class="hidden text-xs sm:inline-flex sm:items-center sm:gap-1" style="color: var(--aui-text-muted);">
                <kbd class="aui-kbd">Ctrl</kbd>+<kbd class="aui-kbd">S</kbd>
                <span>{{ __('pour enregistrer') }}</span>
            </span>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="submit" form="{{ $modalIdPrefix }}-form" class="aui-btn aui-btn-primary" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </div>

        <div class="aui-modal-footer justify-end" x-show="mode === 'edit' && activeTab === 'menuItems'" x-cloak>
            <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['role-form']);
        }, $__env, $__env))();
    }
@endphp
