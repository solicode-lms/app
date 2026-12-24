{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'eMetadataDefinition';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'eMetadataDefinition',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'eMetadataDefinition.eMetadata',
                'foreignKey' => 'e_metadata_definition_id',
                'tab' => 'eMetadata',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::eMetadataDefinition.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::eMetadataDefinition.singular'),
        'bulkTitlePrefix' => __('PkgGapp::eMetadataDefinition.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'eMetadataDefinition_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'groupe' => '',
            'type' => '',
            'scope' => '',
            'description' => '',
            'default_value' => '',
        ],
        'urls' => [
            'store' => route('eMetadataDefinitions.store'),
            'update' => route('eMetadataDefinitions.update', ['eMetadataDefinition' => ':id']),
            'show' => route('eMetadataDefinitions.show', ['eMetadataDefinition' => ':id']),
            'bulkUpdate' => route('eMetadataDefinitions.bulkUpdate'),
            'dataCalcul' => route('eMetadataDefinitions.dataCalcul'),
        ],
    ];
@endphp

@section('eMetadataDefinition-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-database mr-1"></i> {{ __('PkgGapp::eMetadataDefinition.singular') }}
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
                            {{ ucfirst(__('PkgGapp::eMetadataDefinition.name')) }}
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
                            placeholder="{{ __('PkgGapp::eMetadataDefinition.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('groupe')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="groupe"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_groupe"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_groupe">
                            {{ ucfirst(__('PkgGapp::eMetadataDefinition.groupe')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_groupe"
                            name="groupe"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.groupe, 'bg-light': isReadOnly('groupe') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('groupe')"
                            :disabled="isLocked('groupe')"
                            placeholder="{{ __('PkgGapp::eMetadataDefinition.groupe') }}"
                            x-model="form.groupe"
                            @input="markBulkField('groupe')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.groupe" x-text="errors.groupe?.[0]"></div>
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
                            {{ ucfirst(__('PkgGapp::eMetadataDefinition.type')) }}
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
                            placeholder="{{ __('PkgGapp::eMetadataDefinition.type') }}"
                            x-model="form.type"
                            @input="markBulkField('type')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.type" x-text="errors.type?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('scope')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="scope"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_scope"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_scope">
                            {{ ucfirst(__('PkgGapp::eMetadataDefinition.scope')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_scope"
                            name="scope"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.scope, 'bg-light': isReadOnly('scope') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('scope')"
                            :disabled="isLocked('scope')"
                            placeholder="{{ __('PkgGapp::eMetadataDefinition.scope') }}"
                            x-model="form.scope"
                            @input="markBulkField('scope')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.scope" x-text="errors.scope?.[0]"></div>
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
                            {{ ucfirst(__('PkgGapp::eMetadataDefinition.description')) }}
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('default_value')">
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
                            {{ ucfirst(__('PkgGapp::eMetadataDefinition.default_value')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_default_value"
                            name="default_value"
                            rows="4"
                            class="form-control"
                            :class="{ 'is-invalid': errors.default_value, 'bg-light': isReadOnly('default_value') }"
                            :readonly="isReadOnly('default_value')"
                            :disabled="isLocked('default_value')"
                            x-model="form.default_value"
                            @input="markBulkField('default_value')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.default_value" x-text="errors.default_value?.[0]"></div>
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
                'channel' => 'eMetadataDefinition.eMetadata',
                'modalIdPrefix' => 'eMetadataDefinition-eMetadata',
                'includeModals' => false,
                'lockedFields' => ['e_metadata_definition_id'],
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
