{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'eDataField';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'eDataField',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'eDataField.eMetadata',
                'foreignKey' => 'e_data_field_id',
                'tab' => 'eMetadata',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::eDataField.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::eDataField.singular'),
        'bulkTitlePrefix' => __('PkgGapp::eDataField.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'eDataField_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'e_model_id' => '',
            'data_type' => '',
            'default_value' => '',
            'column_name' => '',
            'e_relationship_id' => '',
            'field_order' => '',
            'db_primaryKey' => false,
            'db_nullable' => false,
            'db_unique' => false,
            'calculable' => false,
            'calculable_sql' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('eDataFields.store'),
            'update' => route('eDataFields.update', ['eDataField' => ':id']),
            'show' => route('eDataFields.show', ['eDataField' => ':id']),
            'bulkUpdate' => route('eDataFields.bulkUpdate'),
            'dataCalcul' => route('eDataFields.dataCalcul'),
        ],
    ];
@endphp

@section('eDataField-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-th mr-1"></i> {{ __('PkgGapp::eDataField.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'eMetadata' }"
                   @click.prevent="activeTab = 'eMetadata'">
                    <i class="fas fa-th-list mr-1"></i> {{ __('PkgGapp::eMetadatum.plural') }}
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
                    <div class="form-group col-12 col-md-3" x-show="canEditField('name')">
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
                            {{ ucfirst(__('PkgGapp::eDataField.name')) }}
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
                            placeholder="{{ __('PkgGapp::eDataField.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-3" x-show="canEditField('e_model_id')">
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
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_e_model_id"
                            name="e_model_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.e_model_id, 'bg-light': isReadOnly('e_model_id') }"
                            :required="mode !== 'bulk'"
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



                    <div class="form-group col-12 col-md-3" x-show="canEditField('data_type')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="data_type"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_data_type"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_data_type">
                            {{ ucfirst(__('PkgGapp::eDataField.data_type')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_data_type"
                            name="data_type"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.data_type, 'bg-light': isReadOnly('data_type') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('data_type')"
                            :disabled="isLocked('data_type')"
                            placeholder="{{ __('PkgGapp::eDataField.data_type') }}"
                            x-model="form.data_type"
                            @input="markBulkField('data_type')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.data_type" x-text="errors.data_type?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-3" x-show="canEditField('default_value')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="default_value"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_default_value"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_default_value">
                            {{ ucfirst(__('PkgGapp::eDataField.default_value')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_default_value"
                            name="default_value"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.default_value, 'bg-light': isReadOnly('default_value') }"
                            :readonly="isReadOnly('default_value')"
                            :disabled="isLocked('default_value')"
                            placeholder="{{ __('PkgGapp::eDataField.default_value') }}"
                            x-model="form.default_value"
                            @input="markBulkField('default_value')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.default_value" x-text="errors.default_value?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('column_name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="column_name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_column_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_column_name">
                            {{ ucfirst(__('PkgGapp::eDataField.column_name')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_column_name"
                            name="column_name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.column_name, 'bg-light': isReadOnly('column_name') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('column_name')"
                            :disabled="isLocked('column_name')"
                            placeholder="{{ __('PkgGapp::eDataField.column_name') }}"
                            x-model="form.column_name"
                            @input="markBulkField('column_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.column_name" x-text="errors.column_name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-3" x-show="canEditField('e_relationship_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('e_relationship_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="e_relationship_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_e_relationship_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_e_relationship_id">
                            {{ ucfirst(__('PkgGapp::eRelationship.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_e_relationship_id"
                            name="e_relationship_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.e_relationship_id, 'bg-light': isReadOnly('e_relationship_id') }"
                            :disabled="isLocked('e_relationship_id') || isReadOnly('e_relationship_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($eRelationships ?? collect()) as $eRelationship)
                                <option value="{{ $eRelationship->id }}">
                                    {{ $eRelationship }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.e_relationship_id" x-text="errors.e_relationship_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-3" x-show="canEditField('field_order')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="field_order"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_field_order"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_field_order">
                            {{ ucfirst(__('PkgGapp::eDataField.field_order')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_field_order"
                            name="field_order"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.field_order, 'bg-light': isReadOnly('field_order') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('field_order')"
                            :disabled="isLocked('field_order')"
                            placeholder="{{ __('PkgGapp::eDataField.field_order') }}"
                            x-model="form.field_order"
                            @input="markBulkField('field_order')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.field_order" x-text="errors.field_order?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-2" x-show="canEditField('db_primaryKey')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="db_primaryKey"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_db_primaryKey"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_db_primaryKey">
                            {{ ucfirst(__('PkgGapp::eDataField.db_primaryKey')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('db_primaryKey') }"
                                id="{{ $modalIdPrefix }}_db_primaryKey"
                                name="db_primaryKey"
                                :disabled="isLocked('db_primaryKey') || isReadOnly('db_primaryKey')"
                                x-model="form.db_primaryKey"
                                @change="markBulkField('db_primaryKey')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_db_primaryKey" x-text="form.db_primaryKey ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.db_primaryKey" x-text="errors.db_primaryKey?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-2" x-show="canEditField('db_nullable')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="db_nullable"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_db_nullable"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_db_nullable">
                            {{ ucfirst(__('PkgGapp::eDataField.db_nullable')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('db_nullable') }"
                                id="{{ $modalIdPrefix }}_db_nullable"
                                name="db_nullable"
                                :disabled="isLocked('db_nullable') || isReadOnly('db_nullable')"
                                x-model="form.db_nullable"
                                @change="markBulkField('db_nullable')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_db_nullable" x-text="form.db_nullable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.db_nullable" x-text="errors.db_nullable?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-2" x-show="canEditField('db_unique')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="db_unique"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_db_unique"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_db_unique">
                            {{ ucfirst(__('PkgGapp::eDataField.db_unique')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('db_unique') }"
                                id="{{ $modalIdPrefix }}_db_unique"
                                name="db_unique"
                                :disabled="isLocked('db_unique') || isReadOnly('db_unique')"
                                x-model="form.db_unique"
                                @change="markBulkField('db_unique')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_db_unique" x-text="form.db_unique ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.db_unique" x-text="errors.db_unique?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-2" x-show="canEditField('calculable')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="calculable"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_calculable"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_calculable">
                            {{ ucfirst(__('PkgGapp::eDataField.calculable')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('calculable') }"
                                id="{{ $modalIdPrefix }}_calculable"
                                name="calculable"
                                :disabled="isLocked('calculable') || isReadOnly('calculable')"
                                x-model="form.calculable"
                                @change="markBulkField('calculable')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_calculable" x-text="form.calculable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.calculable" x-text="errors.calculable?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('calculable_sql')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="calculable_sql"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_calculable_sql"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_calculable_sql">
                            {{ ucfirst(__('PkgGapp::eDataField.calculable_sql')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_calculable_sql"
                            name="calculable_sql"
                            rows="4"
                            class="form-control"
                            :class="{ 'is-invalid': errors.calculable_sql, 'bg-light': isReadOnly('calculable_sql') }"
                            :readonly="isReadOnly('calculable_sql')"
                            :disabled="isLocked('calculable_sql')"
                            x-model="form.calculable_sql"
                            @input="markBulkField('calculable_sql')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.calculable_sql" x-text="errors.calculable_sql?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('description')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="description"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_description"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_description">
                            {{ ucfirst(__('PkgGapp::eDataField.description')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_description"
                            name="description"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.description, 'bg-light': isReadOnly('description') }"
                            :readonly="isReadOnly('description')"
                            :disabled="isLocked('description')"
                            x-model="form.description"
                            @input="markBulkField('description')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.description" x-text="errors.description?.[0]"></div>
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
        <div x-show="mode === 'edit' && activeTab === 'eMetadata'" x-cloak>
            @include('PkgGapp::eMetadatum._index', [
                'isMany' => true,
                'channel' => 'eDataField.eMetadata',
                'modalIdPrefix' => 'eDataField-eMetadata',
                'includeModals' => false,
                'lockedFields' => ['e_data_field_id'],
                'eModels' => $eModels ?? collect(),
                'eDataFields' => $eDataFields ?? collect(),
                'eMetadataDefinitions' => $eMetadataDefinitions ?? collect(),
                'eMetadatumPermissions' => $eMetadatumPermissions ?? ($permissions ?? []),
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
