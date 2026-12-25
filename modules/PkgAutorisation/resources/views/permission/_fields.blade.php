{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'permission';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'permission',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAutorisation::permission.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAutorisation::permission.singular'),
        'bulkTitlePrefix' => __('PkgAutorisation::permission.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'permission_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'guard_name' => '',
            'controller_id' => '',
            'features' => [],
            'roles' => [],
        ],
        'urls' => [
            'store' => route('permissions.store'),
            'update' => route('permissions.update', ['permission' => ':id']),
            'show' => route('permissions.show', ['permission' => ':id']),
            'bulkUpdate' => route('permissions.bulkUpdate'),
            'dataCalcul' => route('permissions.dataCalcul'),
        ],
    ];
@endphp

@section('permission-form')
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
                            {{ ucfirst(__('PkgAutorisation::permission.name')) }}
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
                            placeholder="{{ __('PkgAutorisation::permission.name') }}"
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
                            {{ ucfirst(__('PkgAutorisation::permission.guard_name')) }}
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
                            placeholder="{{ __('PkgAutorisation::permission.guard_name') }}"
                            x-model="form.guard_name"
                            @input="markBulkField('guard_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.guard_name" x-text="errors.guard_name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('controller_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('controller_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="controller_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_controller_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_controller_id">
                            {{ ucfirst(__('Core::sysController.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_controller_id"
                            name="controller_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.controller_id, 'bg-light': isReadOnly('controller_id') }"
                            :disabled="isLocked('controller_id') || isReadOnly('controller_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($controllers ?? collect()) as $sysController)
                                <option value="{{ $sysController->id }}">
                                    {{ $sysController }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.controller_id" x-text="errors.controller_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('features')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="features"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_features"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_features">
                            {{ ucfirst(__('Core::feature.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_features"
                            name="features[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.features, 'bg-light': isReadOnly('features') }"
                            :disabled="isLocked('features') || isReadOnly('features')"
                            multiple="multiple"
                        >
                            @foreach(($features ?? collect()) as $feature)
                                <option value="{{ $feature->id }}">
                                    {{ $feature }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.features" x-text="errors.features?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('roles')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="roles"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_roles"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_roles">
                            {{ ucfirst(__('PkgAutorisation::role.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_roles"
                            name="roles[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.roles, 'bg-light': isReadOnly('roles') }"
                            :disabled="isLocked('roles') || isReadOnly('roles')"
                            multiple="multiple"
                        >
                            @foreach(($roles ?? collect()) as $role)
                                <option value="{{ $role->id }}">
                                    {{ $role }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.roles" x-text="errors.roles?.[0]"></div>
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
            unset($this->sections['permission-form']);
        }, $__env, $__env))();
    }
@endphp
