{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'tache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'tache',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'tache.realisationTaches',
                'foreignKey' => 'tache_id',
                'tab' => 'realisationTaches',
            ],
            [
                'channel' => 'tache.tacheAffectations',
                'foreignKey' => 'tache_id',
                'tab' => 'tacheAffectations',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCreationTache::tache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCreationTache::tache.singular'),
        'bulkTitlePrefix' => __('PkgCreationTache::tache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'tache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'ordre' => '',
            'priorite' => '',
            'titre' => '',
            'projet_id' => '',
            'description' => '',
            'dateDebut' => '',
            'dateFin' => '',
            'note' => '',
            'equipe_projet_id' => '',
            'is_live_coding_task' => false,
            'phase_evaluation_id' => '',
            'chapitre_id' => '',
            'seuil_live_coding' => '',
            'livrables' => [],
            'mobilisation_ua_id' => '',
            'projet_origine_note_id' => '',
        ],
        'urls' => [
            'store' => route('taches.store'),
            'update' => route('taches.update', ['tache' => ':id']),
            'show' => route('taches.show', ['tache' => ':id']),
            'bulkUpdate' => route('taches.bulkUpdate'),
            'dataCalcul' => route('taches.dataCalcul'),
        ],
    ];
@endphp

@section('tache-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCreationTache::tache.singular')"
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
                <i class="fas fa-tasks"></i>
                <span>{{ __('PkgCreationTache::tache.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationTaches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationTaches'">
                <i class="fas fa-laptop-code"></i>
                <span>{{ __('PkgRealisationTache::realisationTache.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'tacheAffectations'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'tacheAffectations'">
                <i class="fas fa-table"></i>
                <span>{{ __('PkgRealisationTache::tacheAffectation.plural') }}</span>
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
                {{ __('Informations Principales') }}
            </h5>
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
                            <span>{{ ucfirst(__('PkgCreationTache::tache.ordre')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgCreationTache::tache.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-2" x-show="canEditField('priorite')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="priorite"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_priorite"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_priorite" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.priorite')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_priorite"
                        name="priorite"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.priorite }"
                        :readonly="isReadOnly('priorite')"
                        :disabled="isLocked('priorite')"
                        placeholder="{{ __('PkgCreationTache::tache.priorite') }}"
                        x-model="form.priorite"
                        @input="markBulkField('priorite')"
                    >

                    <p class="aui-error" x-show="errors.priorite" x-text="errors.priorite?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('titre')">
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
                            <span>{{ ucfirst(__('PkgCreationTache::tache.titre')) }}</span>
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
                        placeholder="{{ __('PkgCreationTache::tache.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_projet_id"
                        name="projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.projet_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('projet_id') || isReadOnly('projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($projets ?? collect()) as $projet)
                            <option value="{{ $projet->id }}">
                                {{ $projet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.projet_id" x-text="errors.projet_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgCreationTache::tache.description')) }}</span>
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
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Pédagogie') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('is_live_coding_task')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_live_coding_task"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_live_coding_task"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_live_coding_task" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.is_live_coding_task')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_live_coding_task" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_live_coding_task"
                            name="is_live_coding_task"
                            :disabled="isLocked('is_live_coding_task') || isReadOnly('is_live_coding_task')"
                            x-model="form.is_live_coding_task"
                            @change="markBulkField('is_live_coding_task')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_live_coding_task ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_live_coding_task" x-text="errors.is_live_coding_task?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('chapitre_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('chapitre_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="chapitre_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_chapitre_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_chapitre_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_chapitre_id"
                        name="chapitre_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.chapitre_id }"
                        :disabled="isLocked('chapitre_id') || isReadOnly('chapitre_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($chapitres ?? collect()) as $chapitre)
                            <option value="{{ $chapitre->id }}">
                                {{ $chapitre }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.chapitre_id" x-text="errors.chapitre_id?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Évaluation') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('note')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="note"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_note"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_note" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.note')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_note"
                        name="note"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.note }"
                        :readonly="isReadOnly('note')"
                        :disabled="isLocked('note')"
                        placeholder="{{ __('PkgCreationTache::tache.note') }}"
                        x-model="form.note"
                        @input="markBulkField('note')"
                    >

                    <p class="aui-error" x-show="errors.note" x-text="errors.note?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('phase_evaluation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('phase_evaluation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="phase_evaluation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_phase_evaluation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_phase_evaluation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_phase_evaluation_id"
                        name="phase_evaluation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.phase_evaluation_id }"
                        :disabled="isLocked('phase_evaluation_id') || isReadOnly('phase_evaluation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($phaseEvaluations ?? collect()) as $phaseEvaluation)
                            <option value="{{ $phaseEvaluation->id }}">
                                {{ $phaseEvaluation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.phase_evaluation_id" x-text="errors.phase_evaluation_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('livrables')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="livrables"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_livrables"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_livrables" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_livrables"
                        name="livrables[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.livrables }"
                        :disabled="isLocked('livrables') || isReadOnly('livrables')"
                        multiple="multiple"
                    >
                        @foreach(($livrables ?? collect()) as $livrable)
                            <option value="{{ $livrable->id }}">
                                {{ $livrable }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.livrables" x-text="errors.livrables?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('mobilisation_ua_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('mobilisation_ua_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="mobilisation_ua_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_mobilisation_ua_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_mobilisation_ua_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::mobilisationUa.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_mobilisation_ua_id"
                        name="mobilisation_ua_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.mobilisation_ua_id }"
                        :disabled="isLocked('mobilisation_ua_id') || isReadOnly('mobilisation_ua_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($mobilisationUas ?? collect()) as $mobilisationUa)
                            <option value="{{ $mobilisationUa->id }}">
                                {{ $mobilisationUa }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.mobilisation_ua_id" x-text="errors.mobilisation_ua_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('projet_origine_note_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('projet_origine_note_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="projet_origine_note_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_projet_origine_note_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_projet_origine_note_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_projet_origine_note_id"
                        name="projet_origine_note_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.projet_origine_note_id }"
                        :disabled="isLocked('projet_origine_note_id') || isReadOnly('projet_origine_note_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($projetOrigineNotes ?? collect()) as $projet)
                            <option value="{{ $projet->id }}">
                                {{ $projet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.projet_origine_note_id" x-text="errors.projet_origine_note_id?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Planification') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('dateDebut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="dateDebut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_dateDebut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_dateDebut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.dateDebut')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_dateDebut"
                        name="dateDebut"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.dateDebut }"
                        :readonly="isReadOnly('dateDebut')"
                        :disabled="isLocked('dateDebut')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.dateDebut"
                        @input="markBulkField('dateDebut')"
                    >

                    <p class="aui-error" x-show="errors.dateDebut" x-text="errors.dateDebut?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('dateFin')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="dateFin"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_dateFin"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_dateFin" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.dateFin')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_dateFin"
                        name="dateFin"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.dateFin }"
                        :readonly="isReadOnly('dateFin')"
                        :disabled="isLocked('dateFin')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.dateFin"
                        @input="markBulkField('dateFin')"
                    >

                    <p class="aui-error" x-show="errors.dateFin" x-text="errors.dateFin?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('equipe_projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('equipe_projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="equipe_projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_equipe_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_equipe_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::equipeProjet.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_equipe_projet_id"
                        name="equipe_projet_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.equipe_projet_id }"
                        :disabled="isLocked('equipe_projet_id') || isReadOnly('equipe_projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($equipeProjets ?? collect()) as $equipeProjet)
                            <option value="{{ $equipeProjet->id }}" data-color="{{ $equipeProjet->sysColor?->hex }}">
                                {{ $equipeProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.equipe_projet_id" x-text="errors.equipe_projet_id?.[0]"></p>
                </div>



            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('seuil_live_coding')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="seuil_live_coding"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_seuil_live_coding"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_seuil_live_coding" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.seuil_live_coding')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_seuil_live_coding"
                        name="seuil_live_coding"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.seuil_live_coding }"
                        :readonly="isReadOnly('seuil_live_coding')"
                        :disabled="isLocked('seuil_live_coding')"
                        placeholder="{{ __('PkgCreationTache::tache.seuil_live_coding') }}"
                        x-model="form.seuil_live_coding"
                        @input="markBulkField('seuil_live_coding')"
                    >

                    <p class="aui-error" x-show="errors.seuil_live_coding" x-text="errors.seuil_live_coding?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationTaches'" x-cloak>
            @include('PkgRealisationTache::realisationTache._index', [
                'isMany' => true,
                'channel' => 'tache.realisationTaches',
                'modalIdPrefix' => 'tache-realisationTaches',
                'includeModals' => false,
                'lockedFields' => ['tache_id'],
                'taches' => $taches ?? collect(),
                'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
                'realisationProjets' => $realisationProjets ?? collect(),
                'tacheAffectations' => $tacheAffectations ?? collect(),
                'realisationTachePermissions' => $realisationTachePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'tacheAffectations'" x-cloak>
            @include('PkgRealisationTache::tacheAffectation._index', [
                'isMany' => true,
                'channel' => 'tache.tacheAffectations',
                'modalIdPrefix' => 'tache-tacheAffectations',
                'includeModals' => false,
                'lockedFields' => ['tache_id'],
                'taches' => $taches ?? collect(),
                'affectationProjets' => $affectationProjets ?? collect(),
                'tacheAffectationPermissions' => $tacheAffectationPermissions ?? ($permissions ?? []),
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
            unset($this->sections['tache-form']);
        }, $__env, $__env))();
    }
@endphp
