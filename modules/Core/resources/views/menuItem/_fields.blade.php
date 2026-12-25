{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'menuItem';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'menuItem',
        'channel' => $channel,
        'afterCreateAction' => 'close',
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

                <h6 class="debut-groupe-title text-info">{{ __('Rôle et structure') }}</h6>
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



                    <div class="form-group col-12 col-md-4" x-show="canEditField('parent_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('parent_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="parent_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_parent_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_parent_id">
                            {{ ucfirst(__('Core::menuItem.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_parent_id"
                            name="parent_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.parent_id, 'bg-light': isReadOnly('parent_id') }"
                            :disabled="isLocked('parent_id') || isReadOnly('parent_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($parents ?? collect()) as $menuItem)
                                <option value="{{ $menuItem->id }}">
                                    {{ $menuItem }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.parent_id" x-text="errors.parent_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-4" x-show="canEditField('sys_module_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('sys_module_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="sys_module_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_sys_module_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_sys_module_id">
                            {{ ucfirst(__('Core::sysModule.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_sys_module_id"
                            name="sys_module_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.sys_module_id, 'bg-light': isReadOnly('sys_module_id') }"
                            :disabled="isLocked('sys_module_id') || isReadOnly('sys_module_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($sysModules ?? collect()) as $sysModule)
                                <option value="{{ $sysModule->id }}" data-color="{{ $sysModule->sysColor?->hex }}">
                                    {{ $sysModule }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.sys_module_id" x-text="errors.sys_module_id?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Affichage et statut') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('label')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="label"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_label"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_label">
                            {{ ucfirst(__('Core::menuItem.label')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_label"
                            name="label"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.label, 'bg-light': isReadOnly('label') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('label')"
                            :disabled="isLocked('label')"
                            placeholder="{{ __('Core::menuItem.label') }}"
                            x-model="form.label"
                            @input="markBulkField('label')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.label" x-text="errors.label?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-4" x-show="canEditField('icon')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="icon"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_icon"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_icon">
                            {{ ucfirst(__('Core::menuItem.icon')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_icon"
                            name="icon"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.icon, 'bg-light': isReadOnly('icon') }"
                            :readonly="isReadOnly('icon')"
                            :disabled="isLocked('icon')"
                            placeholder="{{ __('Core::menuItem.icon') }}"
                            x-model="form.icon"
                            @input="markBulkField('icon')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.icon" x-text="errors.icon?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-2" x-show="canEditField('ordre')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="ordre"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_ordre"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_ordre">
                            {{ ucfirst(__('Core::menuItem.ordre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre, 'bg-light': isReadOnly('ordre') }"
                            :readonly="isReadOnly('ordre')"
                            :disabled="isLocked('ordre')"
                            placeholder="{{ __('Core::menuItem.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_active')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_active"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_active"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_active">
                            {{ ucfirst(__('Core::menuItem.is_active')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_active') }"
                                id="{{ $modalIdPrefix }}_is_active"
                                name="is_active"
                                :disabled="isLocked('is_active') || isReadOnly('is_active')"
                                x-model="form.is_active"
                                @change="markBulkField('is_active')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_active" x-text="form.is_active ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_active" x-text="errors.is_active?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_custom')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_custom"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_custom"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_custom">
                            {{ ucfirst(__('Core::menuItem.is_custom')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_custom') }"
                                id="{{ $modalIdPrefix }}_is_custom"
                                name="is_custom"
                                :disabled="isLocked('is_custom') || isReadOnly('is_custom')"
                                x-model="form.is_custom"
                                @change="markBulkField('is_custom')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_custom" x-text="form.is_custom ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_custom" x-text="errors.is_custom?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Navigation et droits') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-4" x-show="canEditField('route_name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="route_name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_route_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_route_name">
                            {{ ucfirst(__('Core::menuItem.route_name')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_route_name"
                            name="route_name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.route_name, 'bg-light': isReadOnly('route_name') }"
                            :readonly="isReadOnly('route_name')"
                            :disabled="isLocked('route_name')"
                            placeholder="{{ __('Core::menuItem.route_name') }}"
                            x-model="form.route_name"
                            @input="markBulkField('route_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.route_name" x-text="errors.route_name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-4" x-show="canEditField('permission_name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="permission_name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_permission_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_permission_name">
                            {{ ucfirst(__('Core::menuItem.permission_name')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_permission_name"
                            name="permission_name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.permission_name, 'bg-light': isReadOnly('permission_name') }"
                            :readonly="isReadOnly('permission_name')"
                            :disabled="isLocked('permission_name')"
                            placeholder="{{ __('Core::menuItem.permission_name') }}"
                            x-model="form.permission_name"
                            @input="markBulkField('permission_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.permission_name" x-text="errors.permission_name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-4" x-show="canEditField('url_pattern')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="url_pattern"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_url_pattern"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_url_pattern">
                            {{ ucfirst(__('Core::menuItem.url_pattern')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_url_pattern"
                            name="url_pattern"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.url_pattern, 'bg-light': isReadOnly('url_pattern') }"
                            :readonly="isReadOnly('url_pattern')"
                            :disabled="isLocked('url_pattern')"
                            placeholder="{{ __('Core::menuItem.url_pattern') }}"
                            x-model="form.url_pattern"
                            @input="markBulkField('url_pattern')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.url_pattern" x-text="errors.url_pattern?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('route_params')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="route_params"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_route_params"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_route_params">
                            {{ ucfirst(__('Core::menuItem.route_params')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_route_params"
                            name="route_params"
                            rows="4"
                            class="form-control font-monospace"
                            :class="{ 'is-invalid': errors.route_params }"
                            x-model="form.route_params"
                            @input="markBulkField('route_params')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.route_params" x-text="errors.route_params?.[0]"></div>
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
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['menuItem-form']);
        }, $__env, $__env))();
    }
@endphp
