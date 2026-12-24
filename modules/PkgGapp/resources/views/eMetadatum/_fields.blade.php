{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'eMetadatum';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'eMetadatum',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::eMetadatum.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::eMetadatum.singular'),
        'bulkTitlePrefix' => __('PkgGapp::eMetadatum.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'eMetadatum_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'value_boolean' => false,
            'value_string' => '',
            'value_integer' => '',
            'value_float' => '',
            'value_date' => '',
            'value_datetime' => '',
            'value_enum' => '',
            'value_json' => '',
            'value_text' => '',
            'e_model_id' => '',
            'e_data_field_id' => '',
            'e_metadata_definition_id' => '',
        ],
        'urls' => [
            'store' => route('eMetadata.store'),
            'update' => route('eMetadata.update', ['eMetadatum' => ':id']),
            'show' => route('eMetadata.show', ['eMetadatum' => ':id']),
            'bulkUpdate' => route('eMetadata.bulkUpdate'),
            'dataCalcul' => route('eMetadata.dataCalcul'),
        ],
    ];
@endphp

@section('eMetadatum-form')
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_boolean')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_boolean"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_boolean"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_boolean">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_boolean')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('value_boolean') }"
                                id="{{ $modalIdPrefix }}_value_boolean"
                                name="value_boolean"
                                :disabled="isLocked('value_boolean') || isReadOnly('value_boolean')"
                                x-model="form.value_boolean"
                                @change="markBulkField('value_boolean')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_value_boolean" x-text="form.value_boolean ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.value_boolean" x-text="errors.value_boolean?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_string')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_string"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_string"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_string">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_string')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_value_string"
                            name="value_string"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.value_string, 'bg-light': isReadOnly('value_string') }"
                            :readonly="isReadOnly('value_string')"
                            :disabled="isLocked('value_string')"
                            placeholder="{{ __('PkgGapp::eMetadatum.value_string') }}"
                            x-model="form.value_string"
                            @input="markBulkField('value_string')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.value_string" x-text="errors.value_string?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_integer')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_integer"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_integer"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_integer">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_integer')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_value_integer"
                            name="value_integer"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.value_integer, 'bg-light': isReadOnly('value_integer') }"
                            :readonly="isReadOnly('value_integer')"
                            :disabled="isLocked('value_integer')"
                            placeholder="{{ __('PkgGapp::eMetadatum.value_integer') }}"
                            x-model="form.value_integer"
                            @input="markBulkField('value_integer')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.value_integer" x-text="errors.value_integer?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_float')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_float"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_float"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_float">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_float')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_value_float"
                            name="value_float"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.value_float, 'bg-light': isReadOnly('value_float') }"
                            :readonly="isReadOnly('value_float')"
                            :disabled="isLocked('value_float')"
                            placeholder="{{ __('PkgGapp::eMetadatum.value_float') }}"
                            x-model="form.value_float"
                            @input="markBulkField('value_float')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.value_float" x-text="errors.value_float?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_date')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_date"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_date"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_date">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_date')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_value_date"
                            name="value_date"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.value_date, 'bg-light': isReadOnly('value_date') }"
                            :readonly="isReadOnly('value_date')"
                            :disabled="isLocked('value_date')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.value_date"
                            @input="markBulkField('value_date')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.value_date" x-text="errors.value_date?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_datetime')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_datetime"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_datetime"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_datetime">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_datetime')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_value_datetime"
                            name="value_datetime"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.value_datetime, 'bg-light': isReadOnly('value_datetime') }"
                            :readonly="isReadOnly('value_datetime')"
                            :disabled="isLocked('value_datetime')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.value_datetime"
                            @input="markBulkField('value_datetime')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.value_datetime" x-text="errors.value_datetime?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_enum')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_enum"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_enum"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_enum">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_enum')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_value_enum"
                            name="value_enum"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.value_enum, 'bg-light': isReadOnly('value_enum') }"
                            :readonly="isReadOnly('value_enum')"
                            :disabled="isLocked('value_enum')"
                            placeholder="{{ __('PkgGapp::eMetadatum.value_enum') }}"
                            x-model="form.value_enum"
                            @input="markBulkField('value_enum')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.value_enum" x-text="errors.value_enum?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('value_json')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_json"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_json"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_json">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_json')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_value_json"
                            name="value_json"
                            rows="4"
                            class="form-control font-monospace"
                            :class="{ 'is-invalid': errors.value_json }"
                            x-model="form.value_json"
                            @input="markBulkField('value_json')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.value_json" x-text="errors.value_json?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('value_text')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="value_text"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_value_text"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_text">
                            {{ ucfirst(__('PkgGapp::eMetadatum.value_text')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_value_text"
                            name="value_text"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.value_text, 'bg-light': isReadOnly('value_text') }"
                            :readonly="isReadOnly('value_text')"
                            :disabled="isLocked('value_text')"
                            x-model="form.value_text"
                            @input="markBulkField('value_text')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.value_text" x-text="errors.value_text?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('e_model_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('e_model_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="e_model_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_e_model_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_e_model_id">
                            {{ ucfirst(__('PkgGapp::eModel.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_e_model_id"
                            name="e_model_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.e_model_id, 'bg-light': isReadOnly('e_model_id') }"
                            :disabled="isLocked('e_model_id') || isReadOnly('e_model_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($eModels ?? collect()) as $eModel)
                                <option value="{{ $eModel->id }}">
                                    {{ $eModel }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.e_model_id" x-text="errors.e_model_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('e_data_field_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('e_data_field_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="e_data_field_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_e_data_field_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_e_data_field_id">
                            {{ ucfirst(__('PkgGapp::eDataField.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_e_data_field_id"
                            name="e_data_field_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.e_data_field_id, 'bg-light': isReadOnly('e_data_field_id') }"
                            :disabled="isLocked('e_data_field_id') || isReadOnly('e_data_field_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($eDataFields ?? collect()) as $eDataField)
                                <option value="{{ $eDataField->id }}">
                                    {{ $eDataField }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.e_data_field_id" x-text="errors.e_data_field_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('e_metadata_definition_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('e_metadata_definition_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="e_metadata_definition_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_e_metadata_definition_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_e_metadata_definition_id">
                            {{ ucfirst(__('PkgGapp::eMetadataDefinition.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_e_metadata_definition_id"
                            name="e_metadata_definition_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.e_metadata_definition_id, 'bg-light': isReadOnly('e_metadata_definition_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('e_metadata_definition_id') || isReadOnly('e_metadata_definition_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($eMetadataDefinitions ?? collect()) as $eMetadataDefinition)
                                <option value="{{ $eMetadataDefinition->id }}">
                                    {{ $eMetadataDefinition }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.e_metadata_definition_id" x-text="errors.e_metadata_definition_id?.[0]"></div>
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
