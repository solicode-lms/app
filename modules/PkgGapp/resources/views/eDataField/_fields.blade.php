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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::eDataField.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        <div x-show="mode === 'edit'"
             x-cloak
             class="flex shrink-0 items-center gap-1 border-b px-5 pt-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'main'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'main'">
                <i class="fas fa-th"></i>
                <span>{{ __('PkgGapp::eDataField.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'eMetadata'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'eMetadata'">
                <i class="fas fa-th-list"></i>
                <span>{{ __('PkgGapp::eMetadatum.plural') }}</span>
            </button>
        </div>

        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
        <div x-show="activeTab === 'main'">
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form space-y-4"
              @submit.prevent="submit()"
              novalidate>
            <div x-show="generalError"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
                <span x-text="generalError"></span>
            </div>

            <div x-show="mode === 'bulk'"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                <span>{{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}</span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-3" x-show="canEditField('name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.name')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_name"
                        name="name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.name }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('name')"
                        :disabled="isLocked('name')"
                        placeholder="{{ __('PkgGapp::eDataField.name') }}"
                        x-model="form.name"
                        @input="markBulkField('name')"
                    >

                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('e_model_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('e_model_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="e_model_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_e_model_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_e_model_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eModel.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_e_model_id"
                        name="e_model_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.e_model_id }"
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

                    <p class="aui-error" x-show="errors.e_model_id" x-text="errors.e_model_id?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('data_type')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="data_type"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_data_type"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_data_type" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.data_type')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_data_type"
                        name="data_type"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.data_type }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('data_type')"
                        :disabled="isLocked('data_type')"
                        placeholder="{{ __('PkgGapp::eDataField.data_type') }}"
                        x-model="form.data_type"
                        @input="markBulkField('data_type')"
                    >

                    <p class="aui-error" x-show="errors.data_type" x-text="errors.data_type?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('default_value')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="default_value"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_default_value"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_default_value" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.default_value')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_default_value"
                        name="default_value"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.default_value }"
                        :readonly="isReadOnly('default_value')"
                        :disabled="isLocked('default_value')"
                        placeholder="{{ __('PkgGapp::eDataField.default_value') }}"
                        x-model="form.default_value"
                        @input="markBulkField('default_value')"
                    >

                    <p class="aui-error" x-show="errors.default_value" x-text="errors.default_value?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('column_name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="column_name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_column_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_column_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.column_name')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_column_name"
                        name="column_name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.column_name }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('column_name')"
                        :disabled="isLocked('column_name')"
                        placeholder="{{ __('PkgGapp::eDataField.column_name') }}"
                        x-model="form.column_name"
                        @input="markBulkField('column_name')"
                    >

                    <p class="aui-error" x-show="errors.column_name" x-text="errors.column_name?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('e_relationship_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('e_relationship_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="e_relationship_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_e_relationship_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_e_relationship_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_e_relationship_id"
                        name="e_relationship_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.e_relationship_id }"
                        :disabled="isLocked('e_relationship_id') || isReadOnly('e_relationship_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($eRelationships ?? collect()) as $eRelationship)
                            <option value="{{ $eRelationship->id }}">
                                {{ $eRelationship }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.e_relationship_id" x-text="errors.e_relationship_id?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('field_order')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="field_order"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_field_order"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_field_order" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.field_order')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_field_order"
                        name="field_order"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.field_order }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('field_order')"
                        :disabled="isLocked('field_order')"
                        placeholder="{{ __('PkgGapp::eDataField.field_order') }}"
                        x-model="form.field_order"
                        @input="markBulkField('field_order')"
                    >

                    <p class="aui-error" x-show="errors.field_order" x-text="errors.field_order?.[0]"></p>
                </div>


                <div class="md:col-span-2" x-show="canEditField('db_primaryKey')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="db_primaryKey"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_db_primaryKey"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_db_primaryKey" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.db_primaryKey')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_db_primaryKey" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_db_primaryKey"
                            name="db_primaryKey"
                            :disabled="isLocked('db_primaryKey') || isReadOnly('db_primaryKey')"
                            x-model="form.db_primaryKey"
                            @change="markBulkField('db_primaryKey')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.db_primaryKey ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.db_primaryKey" x-text="errors.db_primaryKey?.[0]"></p>
                </div>


                <div class="md:col-span-2" x-show="canEditField('db_nullable')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="db_nullable"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_db_nullable"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_db_nullable" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.db_nullable')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_db_nullable" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_db_nullable"
                            name="db_nullable"
                            :disabled="isLocked('db_nullable') || isReadOnly('db_nullable')"
                            x-model="form.db_nullable"
                            @change="markBulkField('db_nullable')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.db_nullable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.db_nullable" x-text="errors.db_nullable?.[0]"></p>
                </div>


                <div class="md:col-span-2" x-show="canEditField('db_unique')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="db_unique"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_db_unique"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_db_unique" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.db_unique')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_db_unique" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_db_unique"
                            name="db_unique"
                            :disabled="isLocked('db_unique') || isReadOnly('db_unique')"
                            x-model="form.db_unique"
                            @change="markBulkField('db_unique')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.db_unique ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.db_unique" x-text="errors.db_unique?.[0]"></p>
                </div>


                <div class="md:col-span-2" x-show="canEditField('calculable')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="calculable"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_calculable"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_calculable" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.calculable')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_calculable" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_calculable"
                            name="calculable"
                            :disabled="isLocked('calculable') || isReadOnly('calculable')"
                            x-model="form.calculable"
                            @change="markBulkField('calculable')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.calculable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.calculable" x-text="errors.calculable?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('calculable_sql')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="calculable_sql"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_calculable_sql"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_calculable_sql" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.calculable_sql')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_calculable_sql"
                        name="calculable_sql"
                        rows="4"
                        class="aui-textarea"
                        :class="{ 'aui-input-error': errors.calculable_sql }"
                        :readonly="isReadOnly('calculable_sql')"
                        :disabled="isLocked('calculable_sql')"
                        x-model="form.calculable_sql"
                        @input="markBulkField('calculable_sql')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.calculable_sql" x-text="errors.calculable_sql?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('description')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="description"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_description"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_description" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eDataField.description')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.description }"
                        :readonly="isReadOnly('description')"
                        :disabled="isLocked('description')"
                        x-model="form.description"
                        @input="markBulkField('description')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>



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
        </div>
        </div>

        <div class="aui-modal-footer justify-between" x-show="activeTab === 'main'">
            <span class="hidden text-xs sm:inline-flex sm:items-center sm:gap-1" style="color: var(--aui-text-muted);">
                <kbd class="aui-kbd">Ctrl</kbd>+<kbd class="aui-kbd">S</kbd>
                <span>{{ __('pour enregistrer') }}</span>
            </span>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="submit" form="{{ $modalIdPrefix }}-form" class="aui-btn aui-btn-primary" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </div>

        <div class="aui-modal-footer" x-show="mode === 'edit' && activeTab !== 'main'" x-cloak>
            <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['eDataField-form']);
        }, $__env, $__env))();
    }
@endphp
