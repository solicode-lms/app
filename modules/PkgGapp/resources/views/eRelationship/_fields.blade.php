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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::eRelationship.singular')"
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
                <i class="fas fa-directions"></i>
                <span>{{ __('PkgGapp::eRelationship.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'eDataFields'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'eDataFields'">
                <i class="fas fa-th"></i>
                <span>{{ __('PkgGapp::eDataField.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('name')">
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
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.name')) }}</span>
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
                        placeholder="{{ __('PkgGapp::eRelationship.name') }}"
                        x-model="form.name"
                        @input="markBulkField('name')"
                    >

                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('type')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="type"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_type"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_type" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.type')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_type"
                        name="type"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.type }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('type')"
                        :disabled="isLocked('type')"
                        placeholder="{{ __('PkgGapp::eRelationship.type') }}"
                        x-model="form.type"
                        @input="markBulkField('type')"
                    >

                    <p class="aui-error" x-show="errors.type" x-text="errors.type?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('source_e_model_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('source_e_model_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="source_e_model_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_source_e_model_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_source_e_model_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eModel.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_source_e_model_id"
                        name="source_e_model_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.source_e_model_id }"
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

                    <p class="aui-error" x-show="errors.source_e_model_id" x-text="errors.source_e_model_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('target_e_model_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('target_e_model_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="target_e_model_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_target_e_model_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_target_e_model_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eModel.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_target_e_model_id"
                        name="target_e_model_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.target_e_model_id }"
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

                    <p class="aui-error" x-show="errors.target_e_model_id" x-text="errors.target_e_model_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('cascade_on_delete')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="cascade_on_delete"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_cascade_on_delete"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_cascade_on_delete" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.cascade_on_delete')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_cascade_on_delete" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_cascade_on_delete"
                            name="cascade_on_delete"
                            :disabled="isLocked('cascade_on_delete') || isReadOnly('cascade_on_delete')"
                            x-model="form.cascade_on_delete"
                            @change="markBulkField('cascade_on_delete')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.cascade_on_delete ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.cascade_on_delete" x-text="errors.cascade_on_delete?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_cascade')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_cascade"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_cascade"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_cascade" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.is_cascade')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_cascade" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_cascade"
                            name="is_cascade"
                            :disabled="isLocked('is_cascade') || isReadOnly('is_cascade')"
                            x-model="form.is_cascade"
                            @change="markBulkField('is_cascade')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_cascade ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_cascade" x-text="errors.is_cascade?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.description')) }}</span>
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
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.column_name')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_column_name"
                        name="column_name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.column_name }"
                        :readonly="isReadOnly('column_name')"
                        :disabled="isLocked('column_name')"
                        placeholder="{{ __('PkgGapp::eRelationship.column_name') }}"
                        x-model="form.column_name"
                        @input="markBulkField('column_name')"
                    >

                    <p class="aui-error" x-show="errors.column_name" x-text="errors.column_name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('referenced_table')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="referenced_table"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_referenced_table"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_referenced_table" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.referenced_table')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_referenced_table"
                        name="referenced_table"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.referenced_table }"
                        :readonly="isReadOnly('referenced_table')"
                        :disabled="isLocked('referenced_table')"
                        placeholder="{{ __('PkgGapp::eRelationship.referenced_table') }}"
                        x-model="form.referenced_table"
                        @input="markBulkField('referenced_table')"
                    >

                    <p class="aui-error" x-show="errors.referenced_table" x-text="errors.referenced_table?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('referenced_column')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="referenced_column"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_referenced_column"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_referenced_column" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.referenced_column')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_referenced_column"
                        name="referenced_column"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.referenced_column }"
                        :readonly="isReadOnly('referenced_column')"
                        :disabled="isLocked('referenced_column')"
                        placeholder="{{ __('PkgGapp::eRelationship.referenced_column') }}"
                        x-model="form.referenced_column"
                        @input="markBulkField('referenced_column')"
                    >

                    <p class="aui-error" x-show="errors.referenced_column" x-text="errors.referenced_column?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('through')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="through"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_through"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_through" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.through')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_through"
                        name="through"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.through }"
                        :readonly="isReadOnly('through')"
                        :disabled="isLocked('through')"
                        placeholder="{{ __('PkgGapp::eRelationship.through') }}"
                        x-model="form.through"
                        @input="markBulkField('through')"
                    >

                    <p class="aui-error" x-show="errors.through" x-text="errors.through?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('with_column')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="with_column"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_with_column"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_with_column" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.with_column')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_with_column"
                        name="with_column"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.with_column }"
                        :readonly="isReadOnly('with_column')"
                        :disabled="isLocked('with_column')"
                        placeholder="{{ __('PkgGapp::eRelationship.with_column') }}"
                        x-model="form.with_column"
                        @input="markBulkField('with_column')"
                    >

                    <p class="aui-error" x-show="errors.with_column" x-text="errors.with_column?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('morph_name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="morph_name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_morph_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_morph_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eRelationship.morph_name')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_morph_name"
                        name="morph_name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.morph_name }"
                        :readonly="isReadOnly('morph_name')"
                        :disabled="isLocked('morph_name')"
                        placeholder="{{ __('PkgGapp::eRelationship.morph_name') }}"
                        x-model="form.morph_name"
                        @input="markBulkField('morph_name')"
                    >

                    <p class="aui-error" x-show="errors.morph_name" x-text="errors.morph_name?.[0]"></p>
                </div>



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
            unset($this->sections['eRelationship-form']);
        }, $__env, $__env))();
    }
@endphp
