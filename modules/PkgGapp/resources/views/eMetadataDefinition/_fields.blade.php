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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::eMetadataDefinition.singular')"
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
                <i class="fas fa-database"></i>
                <span>{{ __('PkgGapp::eMetadataDefinition.singular') }}</span>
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
                            <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.name')) }}</span>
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
                        placeholder="{{ __('PkgGapp::eMetadataDefinition.name') }}"
                        x-model="form.name"
                        @input="markBulkField('name')"
                    >

                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('groupe')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="groupe"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_groupe"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_groupe" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.groupe')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_groupe"
                        name="groupe"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.groupe }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('groupe')"
                        :disabled="isLocked('groupe')"
                        placeholder="{{ __('PkgGapp::eMetadataDefinition.groupe') }}"
                        x-model="form.groupe"
                        @input="markBulkField('groupe')"
                    >

                    <p class="aui-error" x-show="errors.groupe" x-text="errors.groupe?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.type')) }}</span>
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
                        placeholder="{{ __('PkgGapp::eMetadataDefinition.type') }}"
                        x-model="form.type"
                        @input="markBulkField('type')"
                    >

                    <p class="aui-error" x-show="errors.type" x-text="errors.type?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('scope')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="scope"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_scope"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_scope" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.scope')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_scope"
                        name="scope"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.scope }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('scope')"
                        :disabled="isLocked('scope')"
                        placeholder="{{ __('PkgGapp::eMetadataDefinition.scope') }}"
                        x-model="form.scope"
                        @input="markBulkField('scope')"
                    >

                    <p class="aui-error" x-show="errors.scope" x-text="errors.scope?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.description')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('default_value')">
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
                            <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.default_value')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_default_value"
                        name="default_value"
                        rows="4"
                        class="aui-textarea"
                        :class="{ 'aui-input-error': errors.default_value }"
                        :readonly="isReadOnly('default_value')"
                        :disabled="isLocked('default_value')"
                        x-model="form.default_value"
                        @input="markBulkField('default_value')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.default_value" x-text="errors.default_value?.[0]"></p>
                </div>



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
            unset($this->sections['eMetadataDefinition-form']);
        }, $__env, $__env))();
    }
@endphp
