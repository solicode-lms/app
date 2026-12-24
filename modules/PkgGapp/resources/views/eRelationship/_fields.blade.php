{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'eRelationship';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'eRelationship',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'eRelationship.eDataFields',
                'foreignKey' => 'e_relationship_id',
                'tab' => 'eDataFields',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::eRelationship.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::eRelationship.singular'),
        'bulkTitlePrefix' => __('PkgGapp::eRelationship.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'eRelationship_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'type' => '',
            'source_e_model_id' => '',
            'target_e_model_id' => '',
            'cascade_on_delete' => false,
            'is_cascade' => false,
            'description' => '',
            'column_name' => '',
            'referenced_table' => '',
            'referenced_column' => '',
            'through' => '',
            'with_column' => '',
            'morph_name' => '',
        ],
        'urls' => [
            'store' => route('eRelationships.store'),
            'update' => route('eRelationships.update', ['eRelationship' => ':id']),
            'show' => route('eRelationships.show', ['eRelationship' => ':id']),
            'bulkUpdate' => route('eRelationships.bulkUpdate'),
            'dataCalcul' => route('eRelationships.dataCalcul'),
        ],
    ];
@endphp

@section('eRelationship-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-directions mr-1"></i> {{ __('PkgGapp::eRelationship.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'eDataFields' }"
                   @click.prevent="activeTab = 'eDataFields'">
                    <i class="fas fa-th mr-1"></i> {{ __('PkgGapp::eDataField.plural') }}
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
                            {{ ucfirst(__('PkgGapp::eRelationship.name')) }}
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
                            placeholder="{{ __('PkgGapp::eRelationship.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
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
                            {{ ucfirst(__('PkgGapp::eRelationship.type')) }}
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
                            placeholder="{{ __('PkgGapp::eRelationship.type') }}"
                            x-model="form.type"
                            @input="markBulkField('type')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.type" x-text="errors.type?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('source_e_model_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('source_e_model_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="source_e_model_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_source_e_model_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_source_e_model_id">
                            {{ ucfirst(__('PkgGapp::eModel.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_source_e_model_id"
                            name="source_e_model_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.source_e_model_id, 'bg-light': isReadOnly('source_e_model_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('source_e_model_id') || isReadOnly('source_e_model_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($sourceEModels ?? collect()) as $eModel)
                                <option value="{{ $eModel->id }}">
                                    {{ $eModel }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.source_e_model_id" x-text="errors.source_e_model_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('target_e_model_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('target_e_model_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="target_e_model_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_target_e_model_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_target_e_model_id">
                            {{ ucfirst(__('PkgGapp::eModel.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_target_e_model_id"
                            name="target_e_model_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.target_e_model_id, 'bg-light': isReadOnly('target_e_model_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('target_e_model_id') || isReadOnly('target_e_model_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($targetEModels ?? collect()) as $eModel)
                                <option value="{{ $eModel->id }}">
                                    {{ $eModel }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.target_e_model_id" x-text="errors.target_e_model_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('cascade_on_delete')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="cascade_on_delete"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_cascade_on_delete"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_cascade_on_delete">
                            {{ ucfirst(__('PkgGapp::eRelationship.cascade_on_delete')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('cascade_on_delete') }"
                                id="{{ $modalIdPrefix }}_cascade_on_delete"
                                name="cascade_on_delete"
                                :disabled="isLocked('cascade_on_delete') || isReadOnly('cascade_on_delete')"
                                x-model="form.cascade_on_delete"
                                @change="markBulkField('cascade_on_delete')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_cascade_on_delete" x-text="form.cascade_on_delete ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.cascade_on_delete" x-text="errors.cascade_on_delete?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_cascade')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_cascade"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_cascade"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_cascade">
                            {{ ucfirst(__('PkgGapp::eRelationship.is_cascade')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_cascade') }"
                                id="{{ $modalIdPrefix }}_is_cascade"
                                name="is_cascade"
                                :disabled="isLocked('is_cascade') || isReadOnly('is_cascade')"
                                x-model="form.is_cascade"
                                @change="markBulkField('is_cascade')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_cascade" x-text="form.is_cascade ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_cascade" x-text="errors.is_cascade?.[0]"></div>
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
                            {{ ucfirst(__('PkgGapp::eRelationship.description')) }}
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
                            {{ ucfirst(__('PkgGapp::eRelationship.column_name')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_column_name"
                            name="column_name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.column_name, 'bg-light': isReadOnly('column_name') }"
                            :readonly="isReadOnly('column_name')"
                            :disabled="isLocked('column_name')"
                            placeholder="{{ __('PkgGapp::eRelationship.column_name') }}"
                            x-model="form.column_name"
                            @input="markBulkField('column_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.column_name" x-text="errors.column_name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('referenced_table')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="referenced_table"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_referenced_table"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_referenced_table">
                            {{ ucfirst(__('PkgGapp::eRelationship.referenced_table')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_referenced_table"
                            name="referenced_table"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.referenced_table, 'bg-light': isReadOnly('referenced_table') }"
                            :readonly="isReadOnly('referenced_table')"
                            :disabled="isLocked('referenced_table')"
                            placeholder="{{ __('PkgGapp::eRelationship.referenced_table') }}"
                            x-model="form.referenced_table"
                            @input="markBulkField('referenced_table')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.referenced_table" x-text="errors.referenced_table?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('referenced_column')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="referenced_column"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_referenced_column"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_referenced_column">
                            {{ ucfirst(__('PkgGapp::eRelationship.referenced_column')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_referenced_column"
                            name="referenced_column"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.referenced_column, 'bg-light': isReadOnly('referenced_column') }"
                            :readonly="isReadOnly('referenced_column')"
                            :disabled="isLocked('referenced_column')"
                            placeholder="{{ __('PkgGapp::eRelationship.referenced_column') }}"
                            x-model="form.referenced_column"
                            @input="markBulkField('referenced_column')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.referenced_column" x-text="errors.referenced_column?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('through')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="through"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_through"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_through">
                            {{ ucfirst(__('PkgGapp::eRelationship.through')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_through"
                            name="through"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.through, 'bg-light': isReadOnly('through') }"
                            :readonly="isReadOnly('through')"
                            :disabled="isLocked('through')"
                            placeholder="{{ __('PkgGapp::eRelationship.through') }}"
                            x-model="form.through"
                            @input="markBulkField('through')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.through" x-text="errors.through?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('with_column')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="with_column"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_with_column"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_with_column">
                            {{ ucfirst(__('PkgGapp::eRelationship.with_column')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_with_column"
                            name="with_column"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.with_column, 'bg-light': isReadOnly('with_column') }"
                            :readonly="isReadOnly('with_column')"
                            :disabled="isLocked('with_column')"
                            placeholder="{{ __('PkgGapp::eRelationship.with_column') }}"
                            x-model="form.with_column"
                            @input="markBulkField('with_column')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.with_column" x-text="errors.with_column?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('morph_name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="morph_name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_morph_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_morph_name">
                            {{ ucfirst(__('PkgGapp::eRelationship.morph_name')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_morph_name"
                            name="morph_name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.morph_name, 'bg-light': isReadOnly('morph_name') }"
                            :readonly="isReadOnly('morph_name')"
                            :disabled="isLocked('morph_name')"
                            placeholder="{{ __('PkgGapp::eRelationship.morph_name') }}"
                            x-model="form.morph_name"
                            @input="markBulkField('morph_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.morph_name" x-text="errors.morph_name?.[0]"></div>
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
        <div x-show="mode === 'edit' && activeTab === 'eDataFields'" x-cloak>
            @include('PkgGapp::eDataField._index', [
                'isMany' => true,
                'channel' => 'eRelationship.eDataFields',
                'modalIdPrefix' => 'eRelationship-eDataFields',
                'includeModals' => false,
                'lockedFields' => ['e_relationship_id'],
                'eModels' => $eModels ?? collect(),
                'eRelationships' => $eRelationships ?? collect(),
                'eDataFieldPermissions' => $eDataFieldPermissions ?? ($permissions ?? []),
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
