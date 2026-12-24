{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'widget';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'widget',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgWidgets::widget.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgWidgets::widget.singular'),
        'bulkTitlePrefix' => __('PkgWidgets::widget.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'widget_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'icon' => '',
            'name' => '',
            'label' => '',
            'definition_metier' => '',
            'type' => '',
            'formule_label' => '',
            'section' => '',
            'is_default_visible' => false,
            'is_active' => false,
            'sys_color_id' => '',
            'roles' => [],
        ],
        'urls' => [
            'store' => route('widgets.store'),
            'update' => route('widgets.update', ['widget' => ':id']),
            'show' => route('widgets.show', ['widget' => ':id']),
            'bulkUpdate' => route('widgets.bulkUpdate'),
            'dataCalcul' => route('widgets.dataCalcul'),
        ],
    ];
@endphp

@section('widget-form')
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
                            {{ ucfirst(__('PkgWidgets::widget.ordre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre, 'bg-light': isReadOnly('ordre') }"
                            :readonly="isReadOnly('ordre')"
                            :disabled="isLocked('ordre')"
                            placeholder="{{ __('PkgWidgets::widget.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-3" x-show="canEditField('icon')">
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
                            {{ ucfirst(__('PkgWidgets::widget.icon')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_icon"
                            name="icon"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.icon, 'bg-light': isReadOnly('icon') }"
                            :readonly="isReadOnly('icon')"
                            :disabled="isLocked('icon')"
                            placeholder="{{ __('PkgWidgets::widget.icon') }}"
                            x-model="form.icon"
                            @input="markBulkField('icon')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.icon" x-text="errors.icon?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-4" x-show="canEditField('name')">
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
                            {{ ucfirst(__('PkgWidgets::widget.name')) }}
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
                            placeholder="{{ __('PkgWidgets::widget.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
                    </div>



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
                            {{ ucfirst(__('PkgWidgets::widget.label')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_label"
                            name="label"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.label, 'bg-light': isReadOnly('label') }"
                            :readonly="isReadOnly('label')"
                            :disabled="isLocked('label')"
                            placeholder="{{ __('PkgWidgets::widget.label') }}"
                            x-model="form.label"
                            @input="markBulkField('label')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.label" x-text="errors.label?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('definition_metier')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="definition_metier"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_definition_metier"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_definition_metier">
                            {{ ucfirst(__('PkgWidgets::widget.definition_metier')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_definition_metier"
                            name="definition_metier"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.definition_metier, 'bg-light': isReadOnly('definition_metier') }"
                            :readonly="isReadOnly('definition_metier')"
                            :disabled="isLocked('definition_metier')"
                            x-model="form.definition_metier"
                            @input="markBulkField('definition_metier')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.definition_metier" x-text="errors.definition_metier?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('type')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="type"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_type"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_type">
                            {{ ucfirst(__('PkgWidgets::widget.type')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_type"
                            name="type"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.type, 'bg-light': isReadOnly('type') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('type')"
                            :disabled="isLocked('type')"
                            placeholder="{{ __('PkgWidgets::widget.type') }}"
                            x-model="form.type"
                            @input="markBulkField('type')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.type" x-text="errors.type?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('formule_label')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="formule_label"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_formule_label"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_formule_label">
                            {{ ucfirst(__('PkgWidgets::widget.formule_label')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_formule_label"
                            name="formule_label"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.formule_label, 'bg-light': isReadOnly('formule_label') }"
                            :readonly="isReadOnly('formule_label')"
                            :disabled="isLocked('formule_label')"
                            placeholder="{{ __('PkgWidgets::widget.formule_label') }}"
                            x-model="form.formule_label"
                            @input="markBulkField('formule_label')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.formule_label" x-text="errors.formule_label?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('section')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="section"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_section"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_section">
                            {{ ucfirst(__('PkgWidgets::widget.section')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_section"
                            name="section"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.section, 'bg-light': isReadOnly('section') }"
                            :readonly="isReadOnly('section')"
                            :disabled="isLocked('section')"
                            placeholder="{{ __('PkgWidgets::widget.section') }}"
                            x-model="form.section"
                            @input="markBulkField('section')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.section" x-text="errors.section?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_default_visible')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_default_visible"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_default_visible"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_default_visible">
                            {{ ucfirst(__('PkgWidgets::widget.is_default_visible')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_default_visible') }"
                                id="{{ $modalIdPrefix }}_is_default_visible"
                                name="is_default_visible"
                                :disabled="isLocked('is_default_visible') || isReadOnly('is_default_visible')"
                                x-model="form.is_default_visible"
                                @change="markBulkField('is_default_visible')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_default_visible" x-text="form.is_default_visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_default_visible" x-text="errors.is_default_visible?.[0]"></div>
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
                            {{ ucfirst(__('PkgWidgets::widget.is_active')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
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



                    <div class="form-group col-12 col-md-3" x-show="canEditField('sys_color_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('sys_color_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="sys_color_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_sys_color_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_sys_color_id">
                            {{ ucfirst(__('Core::sysColor.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_sys_color_id"
                            name="sys_color_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.sys_color_id, 'bg-light': isReadOnly('sys_color_id') }"
                            :disabled="isLocked('sys_color_id') || isReadOnly('sys_color_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($sysColors ?? collect()) as $sysColor)
                                <option value="{{ $sysColor->id }}" data-color="{{ $sysColor->hex }}">
                                    {{ $sysColor }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.sys_color_id" x-text="errors.sys_color_id?.[0]"></div>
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
            unset($this->sections['widget-form']);
        }, $__env, $__env))();
    }
@endphp
