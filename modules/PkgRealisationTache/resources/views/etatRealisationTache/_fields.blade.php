{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'etatRealisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'etatRealisationTache',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'etatRealisationTache.presenceTacheAbsences',
                'foreignKey' => 'ancien_etat_realisation_tache_id',
                'tab' => 'presenceTacheAbsences',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::etatRealisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::etatRealisationTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::etatRealisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'etatRealisationTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => ['formateur_id'],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'nom' => '',
            'workflow_tache_id' => '',
            'sys_color_id' => '',
            'is_editable_only_by_formateur' => false,
            'formateur_id' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('etatRealisationTaches.store'),
            'update' => route('etatRealisationTaches.update', ['etatRealisationTache' => ':id']),
            'show' => route('etatRealisationTaches.show', ['etatRealisationTache' => ':id']),
            'bulkUpdate' => route('etatRealisationTaches.bulkUpdate'),
            'dataCalcul' => route('etatRealisationTaches.dataCalcul'),
        ],
    ];
@endphp

@section('etatRealisationTache-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationTache::etatRealisationTache.singular')"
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
                <i class="fas fa-check"></i>
                <span>{{ __('PkgRealisationTache::etatRealisationTache.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'presenceTacheAbsences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'presenceTacheAbsences'">
                <i class="fas fa-table"></i>
                <span>{{ __('PkgAbsences::presenceTacheAbsence.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('ordre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="ordre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_ordre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_ordre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.ordre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgRealisationTache::etatRealisationTache.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('nom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.nom')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nom"
                        name="nom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.nom }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('nom')"
                        :disabled="isLocked('nom')"
                        placeholder="{{ __('PkgRealisationTache::etatRealisationTache.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('workflow_tache_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('workflow_tache_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="workflow_tache_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_workflow_tache_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_workflow_tache_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::workflowTache.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_workflow_tache_id"
                        name="workflow_tache_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.workflow_tache_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('workflow_tache_id') || isReadOnly('workflow_tache_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($workflowTaches ?? collect()) as $workflowTache)
                            <option value="{{ $workflowTache->id }}" data-color="{{ $workflowTache->sysColor?->hex }}">
                                {{ $workflowTache }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.workflow_tache_id" x-text="errors.workflow_tache_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('sys_color_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('sys_color_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sys_color_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sys_color_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sys_color_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('Core::sysColor.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_sys_color_id"
                        name="sys_color_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.sys_color_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('sys_color_id') || isReadOnly('sys_color_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($sysColors ?? collect()) as $sysColor)
                            <option value="{{ $sysColor->id }}" data-color="{{ $sysColor->hex }}">
                                {{ $sysColor }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.sys_color_id" x-text="errors.sys_color_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_editable_only_by_formateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_editable_only_by_formateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_editable_only_by_formateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_editable_only_by_formateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.is_editable_only_by_formateur')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_editable_only_by_formateur" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_editable_only_by_formateur"
                            name="is_editable_only_by_formateur"
                            :disabled="isLocked('is_editable_only_by_formateur') || isReadOnly('is_editable_only_by_formateur')"
                            x-model="form.is_editable_only_by_formateur"
                            @change="markBulkField('is_editable_only_by_formateur')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_editable_only_by_formateur" x-text="errors.is_editable_only_by_formateur?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('formateur_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('formateur_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="formateur_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_formateur_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_formateur_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::formateur.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_formateur_id"
                        name="formateur_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.formateur_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('formateur_id') || isReadOnly('formateur_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($formateurs ?? collect()) as $formateur)
                            <option value="{{ $formateur->id }}">
                                {{ $formateur }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.formateur_id" x-text="errors.formateur_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.description')) }}</span>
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
        <div x-show="mode === 'edit' && activeTab === 'presenceTacheAbsences'" x-cloak>
            @include('PkgAbsences::presenceTacheAbsence._index', [
                'isMany' => true,
                'channel' => 'etatRealisationTache.presenceTacheAbsences',
                'modalIdPrefix' => 'etatRealisationTache-presenceTacheAbsences',
                'includeModals' => false,
                'lockedFields' => ['ancien_etat_realisation_tache_id'],
                'presences' => $presences ?? collect(),
                'realisationTaches' => $realisationTaches ?? collect(),
                'ancienEtatRealisationTaches' => $ancienEtatRealisationTaches ?? collect(),
                'presenceTacheAbsencePermissions' => $presenceTacheAbsencePermissions ?? ($permissions ?? []),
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
            unset($this->sections['etatRealisationTache-form']);
        }, $__env, $__env))();
    }
@endphp
