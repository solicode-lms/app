{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'menuItem';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'menuItem',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'menuItem.menuItems',
                'foreignKey' => 'parent_id',
                'tab' => 'menuItems',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('Core::menuItem.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('Core::menuItem.singular'),
        'bulkTitlePrefix' => __('Core::menuItem.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'menuItem_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'parent_id' => '',
            'ordre' => '',
            'role_id' => '',
            'label' => '',
            'icon' => '',
            'route_name' => '',
            'permission_name' => '',
            'is_active' => false,
            'sys_module_id' => '',
            'url_pattern' => '',
            'route_params' => '',
            'is_custom' => false,
        ],
        'urls' => [
            'store' => route('menuItems.store'),
            'update' => route('menuItems.update', ['menuItem' => ':id']),
            'show' => route('menuItems.show', ['menuItem' => ':id']),
            'bulkUpdate' => route('menuItems.bulkUpdate'),
            'dataCalcul' => route('menuItems.dataCalcul'),
        ],
    ];
@endphp

@section('menuItem-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-table mr-1"></i> {{ __('Core::menuItem.singular') }}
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

                <h6 class="debut-groupe-title text-info">{{ __('Général') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-4" x-show="canEditField('role_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('role_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="role_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_role_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_role_id">
                            {{ ucfirst(__('PkgAutorisation::role.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_role_id"
                            name="role_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.role_id, 'bg-light': isReadOnly('role_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('role_id') || isReadOnly('role_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($roles ?? collect()) as $role)
                                <option value="{{ $role->id }}">
                                    {{ $role }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.role_id" x-text="errors.role_id?.[0]"></div>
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
                'channel' => 'menuItem.menuItems',
                'modalIdPrefix' => 'menuItem-menuItems',
                'includeModals' => false,
                'lockedFields' => ['parent_id'],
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
            unset($this->sections['menuItem-form']);
        }, $__env, $__env))();
    }
@endphp
