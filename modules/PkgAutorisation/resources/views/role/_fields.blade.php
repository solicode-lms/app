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
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-id-badge mr-1"></i> {{ __('PkgAutorisation::role.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'menuItems' }"
                   @click.prevent="activeTab = 'menuItems'">
                    <i class="fas fa-table mr-1"></i> {{ __('Core::menuItem.plural') }}
                </a>
            </li>
        </ul>

        <div x-show="activeTab === 'main'">
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form"
              @submit.prevent="submit()"
              novalidate>
            <div class="px-1 pt-1 pb-2">
                <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

                <div class="alert alert-light border py-2 px-3 small mb-3" x-show="mode === 'bulk'" x-cloak>
                    <i class="fas fa-info-circle text-info mr-1"></i>
                    {{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}
                </div>

                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_name">
                            {{ ucfirst(__('PkgAutorisation::role.name')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_name"
                            name="name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.name, 'bg-light': isReadOnly('name') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('name')"
                            :disabled="isLocked('name')"
                            placeholder="{{ __('PkgAutorisation::role.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('guard_name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="guard_name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_guard_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_guard_name">
                            {{ ucfirst(__('PkgAutorisation::role.guard_name')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_guard_name"
                            name="guard_name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.guard_name, 'bg-light': isReadOnly('guard_name') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('guard_name')"
                            :disabled="isLocked('guard_name')"
                            placeholder="{{ __('PkgAutorisation::role.guard_name') }}"
                            x-model="form.guard_name"
                            @input="markBulkField('guard_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.guard_name" x-text="errors.guard_name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('permissions')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="permissions"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_permissions"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_permissions">
                            {{ ucfirst(__('PkgAutorisation::permission.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_permissions"
                            name="permissions[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.permissions, 'bg-light': isReadOnly('permissions') }"
                            :disabled="isLocked('permissions') || isReadOnly('permissions')"
                            multiple="multiple"
                        >
                            @foreach(($permissions ?? collect()) as $permission)
                                <option value="{{ $permission->id }}">
                                    {{ $permission }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.permissions" x-text="errors.permissions?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('widgets')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="widgets"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_widgets"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_widgets">
                            {{ ucfirst(__('PkgWidgets::widget.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_widgets"
                            name="widgets[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.widgets, 'bg-light': isReadOnly('widgets') }"
                            :disabled="isLocked('widgets') || isReadOnly('widgets')"
                            multiple="multiple"
                        >
                            @foreach(($widgets ?? collect()) as $widget)
                                <option value="{{ $widget->id }}" data-color="{{ $widget->sysColor?->hex }}">
                                    {{ $widget }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.widgets" x-text="errors.widgets?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('users')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="users"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_users"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_users">
                            {{ ucfirst(__('PkgAutorisation::user.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_users"
                            name="users[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.users, 'bg-light': isReadOnly('users') }"
                            :disabled="isLocked('users') || isReadOnly('users')"
                            multiple="multiple"
                        >
                            @foreach(($users ?? collect()) as $user)
                                <option value="{{ $user->id }}">
                                    {{ $user }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.users" x-text="errors.users?.[0]"></div>
                    </div>




                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="submit" class="btn btn-info ml-2" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save mr-1" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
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

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['role-form']);
        }, $__env, $__env))();
    }
@endphp
