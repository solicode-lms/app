{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'eModel';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'eModel',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'eModel.eDataFields',
                'foreignKey' => 'e_model_id',
                'tab' => 'eDataFields',
            ],
            [
                'channel' => 'eModel.eMetadata',
                'foreignKey' => 'e_model_id',
                'tab' => 'eMetadata',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::eModel.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::eModel.singular'),
        'bulkTitlePrefix' => __('PkgGapp::eModel.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'eModel_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'table_name' => '',
            'is_pivot_table' => false,
            'description' => '',
            'e_package_id' => '',
        ],
        'urls' => [
            'store' => route('eModels.store'),
            'update' => route('eModels.update', ['eModel' => ':id']),
            'show' => route('eModels.show', ['eModel' => ':id']),
            'bulkUpdate' => route('eModels.bulkUpdate'),
            'dataCalcul' => route('eModels.dataCalcul'),
        ],
    ];
@endphp

@section('eModel-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-table mr-1"></i> {{ __('PkgGapp::eModel.singular') }}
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
                            {{ ucfirst(__('PkgGapp::eModel.name')) }}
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
                            placeholder="{{ __('PkgGapp::eModel.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('table_name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="table_name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_table_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_table_name">
                            {{ ucfirst(__('PkgGapp::eModel.table_name')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_table_name"
                            name="table_name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.table_name, 'bg-light': isReadOnly('table_name') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('table_name')"
                            :disabled="isLocked('table_name')"
                            placeholder="{{ __('PkgGapp::eModel.table_name') }}"
                            x-model="form.table_name"
                            @input="markBulkField('table_name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.table_name" x-text="errors.table_name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_pivot_table')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_pivot_table"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_pivot_table"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_pivot_table">
                            {{ ucfirst(__('PkgGapp::eModel.is_pivot_table')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_pivot_table') }"
                                id="{{ $modalIdPrefix }}_is_pivot_table"
                                name="is_pivot_table"
                                :disabled="isLocked('is_pivot_table') || isReadOnly('is_pivot_table')"
                                x-model="form.is_pivot_table"
                                @change="markBulkField('is_pivot_table')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_pivot_table" x-text="form.is_pivot_table ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_pivot_table" x-text="errors.is_pivot_table?.[0]"></div>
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
                            {{ ucfirst(__('PkgGapp::eModel.description')) }}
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('e_package_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('e_package_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="e_package_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_e_package_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_e_package_id">
                            {{ ucfirst(__('PkgGapp::ePackage.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_e_package_id"
                            name="e_package_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.e_package_id, 'bg-light': isReadOnly('e_package_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('e_package_id') || isReadOnly('e_package_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($ePackages ?? collect()) as $ePackage)
                                <option value="{{ $ePackage->id }}">
                                    {{ $ePackage }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.e_package_id" x-text="errors.e_package_id?.[0]"></div>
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
                'channel' => 'eModel.eDataFields',
                'modalIdPrefix' => 'eModel-eDataFields',
                'includeModals' => false,
                'lockedFields' => ['e_model_id'],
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
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'eMetadata'" x-cloak>
            @include('PkgGapp::eMetadatum._index', [
                'isMany' => true,
                'channel' => 'eModel.eMetadata',
                'modalIdPrefix' => 'eModel-eMetadata',
                'includeModals' => false,
                'lockedFields' => ['e_model_id'],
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
