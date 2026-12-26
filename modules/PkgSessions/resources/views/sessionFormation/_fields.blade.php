{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'sessionFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'sessionFormation',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'sessionFormation.alignementUas',
                'foreignKey' => 'session_formation_id',
                'tab' => 'alignementUas',
            ],
            [
                'channel' => 'sessionFormation.livrableSessions',
                'foreignKey' => 'session_formation_id',
                'tab' => 'livrableSessions',
            ],
            [
                'channel' => 'sessionFormation.projets',
                'foreignKey' => 'session_formation_id',
                'tab' => 'projets',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::sessionFormation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::sessionFormation.singular'),
        'bulkTitlePrefix' => __('PkgSessions::sessionFormation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'sessionFormation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'ordre' => '',
            'titre' => '',
            'code' => '',
            'thematique' => '',
            'filiere_id' => '',
            'objectifs_pedagogique' => '',
            'titre_prototype' => '',
            'description_prototype' => '',
            'contraintes_prototype' => '',
            'titre_projet' => '',
            'description_projet' => '',
            'contraintes_projet' => '',
            'remarques' => '',
            'date_debut' => '',
            'date_fin' => '',
            'jour_feries_vacances' => '',
            'annee_formation_id' => '',
        ],
        'urls' => [
            'store' => route('sessionFormations.store'),
            'update' => route('sessionFormations.update', ['sessionFormation' => ':id']),
            'show' => route('sessionFormations.show', ['sessionFormation' => ':id']),
            'bulkUpdate' => route('sessionFormations.bulkUpdate'),
            'dataCalcul' => route('sessionFormations.dataCalcul'),
        ],
    ];
@endphp

@section('sessionFormation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgSessions::sessionFormation.singular')"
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
                <i class="fas fa-map"></i>
                <span>{{ __('PkgSessions::sessionFormation.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'alignementUas'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'alignementUas'">
                <i class="fas fa-road"></i>
                <span>{{ __('PkgSessions::alignementUa.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'livrableSessions'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'livrableSessions'">
                <i class="fas fa-folder"></i>
                <span>{{ __('PkgSessions::livrableSession.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'projets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'projets'">
                <i class="fas fa-rocket"></i>
                <span>{{ __('PkgCreationProjet::projet.plural') }}</span>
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

            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Informations générales') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-10" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre')"
                        :disabled="isLocked('titre')"
                        placeholder="{{ __('PkgSessions::sessionFormation.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('remarques')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarques"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarques"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarques" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.remarques')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_remarques"
                        name="remarques"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.remarques }"
                        :readonly="isReadOnly('remarques')"
                        :disabled="isLocked('remarques')"
                        x-model="form.remarques"
                        @input="markBulkField('remarques')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.remarques" x-text="errors.remarques?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Prototype') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('titre_prototype')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre_prototype"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre_prototype"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre_prototype" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.titre_prototype')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre_prototype"
                        name="titre_prototype"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre_prototype }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre_prototype')"
                        :disabled="isLocked('titre_prototype')"
                        placeholder="{{ __('PkgSessions::sessionFormation.titre_prototype') }}"
                        x-model="form.titre_prototype"
                        @input="markBulkField('titre_prototype')"
                    >

                    <p class="aui-error" x-show="errors.titre_prototype" x-text="errors.titre_prototype?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('description_prototype')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="description_prototype"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_description_prototype"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_description_prototype" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.description_prototype')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description_prototype"
                        name="description_prototype"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.description_prototype }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('description_prototype')"
                        :disabled="isLocked('description_prototype')"
                        x-model="form.description_prototype"
                        @input="markBulkField('description_prototype')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description_prototype" x-text="errors.description_prototype?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('contraintes_prototype')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="contraintes_prototype"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_contraintes_prototype"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_contraintes_prototype" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.contraintes_prototype')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_contraintes_prototype"
                        name="contraintes_prototype"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.contraintes_prototype }"
                        :readonly="isReadOnly('contraintes_prototype')"
                        :disabled="isLocked('contraintes_prototype')"
                        x-model="form.contraintes_prototype"
                        @input="markBulkField('contraintes_prototype')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.contraintes_prototype" x-text="errors.contraintes_prototype?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Projet') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('titre_projet')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre_projet"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre_projet"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre_projet" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.titre_projet')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre_projet"
                        name="titre_projet"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre_projet }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre_projet')"
                        :disabled="isLocked('titre_projet')"
                        placeholder="{{ __('PkgSessions::sessionFormation.titre_projet') }}"
                        x-model="form.titre_projet"
                        @input="markBulkField('titre_projet')"
                    >

                    <p class="aui-error" x-show="errors.titre_projet" x-text="errors.titre_projet?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('description_projet')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="description_projet"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_description_projet"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_description_projet" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.description_projet')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description_projet"
                        name="description_projet"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.description_projet }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('description_projet')"
                        :disabled="isLocked('description_projet')"
                        x-model="form.description_projet"
                        @input="markBulkField('description_projet')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description_projet" x-text="errors.description_projet?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('contraintes_projet')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="contraintes_projet"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_contraintes_projet"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_contraintes_projet" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.contraintes_projet')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_contraintes_projet"
                        name="contraintes_projet"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.contraintes_projet }"
                        :readonly="isReadOnly('contraintes_projet')"
                        :disabled="isLocked('contraintes_projet')"
                        x-model="form.contraintes_projet"
                        @input="markBulkField('contraintes_projet')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.contraintes_projet" x-text="errors.contraintes_projet?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Objectifs pédagogiques') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-12" x-show="canEditField('objectifs_pedagogique')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="objectifs_pedagogique"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_objectifs_pedagogique"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_objectifs_pedagogique" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.objectifs_pedagogique')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_objectifs_pedagogique"
                        name="objectifs_pedagogique"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.objectifs_pedagogique }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('objectifs_pedagogique')"
                        :disabled="isLocked('objectifs_pedagogique')"
                        x-model="form.objectifs_pedagogique"
                        @input="markBulkField('objectifs_pedagogique')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.objectifs_pedagogique" x-text="errors.objectifs_pedagogique?.[0]"></p>
                </div>



            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-2" x-show="canEditField('ordre')">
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
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.ordre')) }}</span>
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
                        placeholder="{{ __('PkgSessions::sessionFormation.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('code')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="code"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_code"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_code" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.code')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_code"
                        name="code"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.code }"
                        :readonly="isReadOnly('code')"
                        :disabled="isLocked('code')"
                        placeholder="{{ __('PkgSessions::sessionFormation.code') }}"
                        x-model="form.code"
                        @input="markBulkField('code')"
                    >

                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('thematique')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="thematique"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_thematique"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_thematique" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.thematique')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_thematique"
                        name="thematique"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.thematique }"
                        :readonly="isReadOnly('thematique')"
                        :disabled="isLocked('thematique')"
                        placeholder="{{ __('PkgSessions::sessionFormation.thematique') }}"
                        x-model="form.thematique"
                        @input="markBulkField('thematique')"
                    >

                    <p class="aui-error" x-show="errors.thematique" x-text="errors.thematique?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('filiere_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('filiere_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="filiere_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_filiere_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_filiere_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::filiere.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_filiere_id"
                        name="filiere_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.filiere_id }"
                        :disabled="isLocked('filiere_id') || isReadOnly('filiere_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($filieres ?? collect()) as $filiere)
                            <option value="{{ $filiere->id }}">
                                {{ $filiere }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.filiere_id" x-text="errors.filiere_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_debut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_debut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_debut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_debut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.date_debut')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_debut"
                        name="date_debut"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_debut }"
                        :readonly="isReadOnly('date_debut')"
                        :disabled="isLocked('date_debut')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_debut"
                        @input="markBulkField('date_debut')"
                    >

                    <p class="aui-error" x-show="errors.date_debut" x-text="errors.date_debut?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_fin')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_fin"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_fin"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_fin" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.date_fin')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_fin"
                        name="date_fin"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_fin }"
                        :readonly="isReadOnly('date_fin')"
                        :disabled="isLocked('date_fin')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_fin"
                        @input="markBulkField('date_fin')"
                    >

                    <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('jour_feries_vacances')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="jour_feries_vacances"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_jour_feries_vacances"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_jour_feries_vacances" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.jour_feries_vacances')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_jour_feries_vacances"
                        name="jour_feries_vacances"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.jour_feries_vacances }"
                        :readonly="isReadOnly('jour_feries_vacances')"
                        :disabled="isLocked('jour_feries_vacances')"
                        x-model="form.jour_feries_vacances"
                        @input="markBulkField('jour_feries_vacances')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.jour_feries_vacances" x-text="errors.jour_feries_vacances?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('annee_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('annee_formation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="annee_formation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_annee_formation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_annee_formation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_annee_formation_id"
                        name="annee_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.annee_formation_id }"
                        :disabled="isLocked('annee_formation_id') || isReadOnly('annee_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($anneeFormations ?? collect()) as $anneeFormation)
                            <option value="{{ $anneeFormation->id }}">
                                {{ $anneeFormation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.annee_formation_id" x-text="errors.annee_formation_id?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'alignementUas'" x-cloak>
            @include('PkgSessions::alignementUa._index', [
                'isMany' => true,
                'channel' => 'sessionFormation.alignementUas',
                'modalIdPrefix' => 'sessionFormation-alignementUas',
                'includeModals' => false,
                'lockedFields' => ['session_formation_id'],
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'sessionFormations' => $sessionFormations ?? collect(),
                'alignementUaPermissions' => $alignementUaPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'livrableSessions'" x-cloak>
            @include('PkgSessions::livrableSession._index', [
                'isMany' => true,
                'channel' => 'sessionFormation.livrableSessions',
                'modalIdPrefix' => 'sessionFormation-livrableSessions',
                'includeModals' => false,
                'lockedFields' => ['session_formation_id'],
                'sessionFormations' => $sessionFormations ?? collect(),
                'natureLivrables' => $natureLivrables ?? collect(),
                'livrableSessionPermissions' => $livrableSessionPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'projets'" x-cloak>
            @include('PkgCreationProjet::projet._index', [
                'isMany' => true,
                'channel' => 'sessionFormation.projets',
                'modalIdPrefix' => 'sessionFormation-projets',
                'includeModals' => false,
                'lockedFields' => ['session_formation_id'],
                'filieres' => $filieres ?? collect(),
                'groupes' => $groupes ?? collect(),
                'sessionFormations' => $sessionFormations ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'projetPermissions' => $projetPermissions ?? ($permissions ?? []),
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
            unset($this->sections['sessionFormation-form']);
        }, $__env, $__env))();
    }
@endphp
