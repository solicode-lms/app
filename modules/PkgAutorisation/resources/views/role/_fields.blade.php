{{-- Gapp v3 --}}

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
            'guard_name' => '',
            'permissions' => [],
            'widgets' => [],
            'users' => [],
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
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        <div x-show="mode === 'edit'"
             x-cloak
             class="flex shrink-0 items-center gap-1 border-b px-5 pt-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'main'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'main'">
                <i class="fas fa-id-badge"></i>
                <span>{{ __('PkgAutorisation::role.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'menuItems'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'menuItems'">
                <i class="fas fa-table"></i>
                <span>{{ __('Core::menuItem.plural') }}</span>
            </button>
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


                <div class="md:col-span-6" x-show="canEditField('permissions')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="permissions"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_permissions"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_permissions" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::permission.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_permissions"
                        name="permissions[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.permissions }"
                        :disabled="isLocked('permissions') || isReadOnly('permissions')"
                        multiple="multiple"
                    >
                        @foreach(($permissions ?? collect()) as $permission)
                            <option value="{{ $permission->id }}">
                                {{ $permission }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.permissions" x-text="errors.permissions?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('widgets')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="widgets"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_widgets"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_widgets" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgWidgets::widget.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_widgets"
                        name="widgets[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.widgets }"
                        :disabled="isLocked('widgets') || isReadOnly('widgets')"
                        multiple="multiple"
                    >
                        @foreach(($widgets ?? collect()) as $widget)
                            <option value="{{ $widget->id }}" data-color="{{ $widget->sysColor?->hex }}">
                                {{ $widget }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.widgets" x-text="errors.widgets?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('users')">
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
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.users" x-text="errors.users?.[0]"></p>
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

        <div class="aui-modal-footer" x-show="mode === 'edit' && activeTab !== 'main'" x-cloak>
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
