{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'affectationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'affectationProjet',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'affectationProjet.realisationProjets',
                'foreignKey' => 'affectation_projet_id',
                'tab' => 'realisationProjets',
            ],
            [
                'channel' => 'affectationProjet.affectationQcmProjets',
                'foreignKey' => 'affectation_projet_id',
                'tab' => 'affectationQcmProjets',
            ],
            [
                'channel' => 'affectationProjet.tacheAffectations',
                'foreignKey' => 'affectation_projet_id',
                'tab' => 'tacheAffectations',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationProjets::affectationProjet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationProjets::affectationProjet.singular'),
        'bulkTitlePrefix' => __('PkgRealisationProjets::affectationProjet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'affectationProjet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => ['projet_id', 'groupe_id'],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'projet_id' => '',
            'groupe_id' => '',
            'annee_formation_id' => '',
            'date_debut' => '',
            'date_fin' => '',
            'seuil_blocage_minutes' => '',
            'seuil_live_coding' => '',
            'echelle_note_cible' => '',
            'evaluateurs' => [],
            'description' => '',
        ],
        'urls' => [
            'store' => route('affectationProjets.store'),
            'update' => route('affectationProjets.update', ['affectationProjet' => ':id']),
            'show' => route('affectationProjets.show', ['affectationProjet' => ':id']),
            'bulkUpdate' => route('affectationProjets.bulkUpdate'),
            'dataCalcul' => route('affectationProjets.dataCalcul'),
        ],
    ];
@endphp

@section('affectationProjet-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationProjets::affectationProjet.singular')"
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
                <i class="fas fa-calendar-check"></i>
                <span>{{ __('PkgRealisationProjets::affectationProjet.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationProjets'">
                <i class="fas fa-laptop"></i>
                <span>{{ __('PkgRealisationProjets::realisationProjet.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'affectationQcmProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'affectationQcmProjets'">
                <i class="fas fa-link"></i>
                <span>{{ __('PkgQcm::affectationQcmProjet.plural') }}</span>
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

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('projet_id')">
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


                <div class="md:col-span-6" x-show="canEditField('groupe_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('groupe_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="groupe_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_groupe_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_groupe_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_groupe_id"
                        name="groupe_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.groupe_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('groupe_id') || isReadOnly('groupe_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($groupes ?? collect()) as $groupe)
                            <option value="{{ $groupe->id }}">
                                {{ $groupe }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.groupe_id" x-text="errors.groupe_id?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('annee_formation_id')">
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
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_annee_formation_id"
                        name="annee_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.annee_formation_id }"
                        :required="mode !== 'bulk'"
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
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.date_debut')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_debut"
                        name="date_debut"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_debut }"
                        :required="mode !== 'bulk'"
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
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.date_fin')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('seuil_blocage_minutes')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="seuil_blocage_minutes"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_seuil_blocage_minutes"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_seuil_blocage_minutes" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.seuil_blocage_minutes')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_seuil_blocage_minutes"
                        name="seuil_blocage_minutes"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.seuil_blocage_minutes }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('seuil_blocage_minutes')"
                        :disabled="isLocked('seuil_blocage_minutes')"
                        placeholder="{{ __('PkgRealisationProjets::affectationProjet.seuil_blocage_minutes') }}"
                        x-model="form.seuil_blocage_minutes"
                        @input="markBulkField('seuil_blocage_minutes')"
                    >

                    <p class="aui-error" x-show="errors.seuil_blocage_minutes" x-text="errors.seuil_blocage_minutes?.[0]"></p>
                </div>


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
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.seuil_live_coding')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_seuil_live_coding"
                        name="seuil_live_coding"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.seuil_live_coding }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('seuil_live_coding')"
                        :disabled="isLocked('seuil_live_coding')"
                        placeholder="{{ __('PkgRealisationProjets::affectationProjet.seuil_live_coding') }}"
                        x-model="form.seuil_live_coding"
                        @input="markBulkField('seuil_live_coding')"
                    >

                    <p class="aui-error" x-show="errors.seuil_live_coding" x-text="errors.seuil_live_coding?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('echelle_note_cible')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="echelle_note_cible"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_echelle_note_cible"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_echelle_note_cible" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.echelle_note_cible')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_echelle_note_cible"
                        name="echelle_note_cible"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.echelle_note_cible }"
                        :readonly="isReadOnly('echelle_note_cible')"
                        :disabled="isLocked('echelle_note_cible')"
                        placeholder="{{ __('PkgRealisationProjets::affectationProjet.echelle_note_cible') }}"
                        x-model="form.echelle_note_cible"
                        @input="markBulkField('echelle_note_cible')"
                    >

                    <p class="aui-error" x-show="errors.echelle_note_cible" x-text="errors.echelle_note_cible?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('evaluateurs')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="evaluateurs"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_evaluateurs"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_evaluateurs" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_evaluateurs"
                        name="evaluateurs[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.evaluateurs }"
                        :disabled="isLocked('evaluateurs') || isReadOnly('evaluateurs')"
                        multiple="multiple"
                    >
                        @foreach(($evaluateurs ?? collect()) as $evaluateur)
                            <option value="{{ $evaluateur->id }}">
                                {{ $evaluateur }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.evaluateurs" x-text="errors.evaluateurs?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.description')) }}</span>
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
        <div x-show="mode === 'edit' && activeTab === 'realisationProjets'" x-cloak>
            @include('PkgRealisationProjets::realisationProjet._index', [
                'isMany' => true,
                'channel' => 'affectationProjet.realisationProjets',
                'modalIdPrefix' => 'affectationProjet-realisationProjets',
                'includeModals' => false,
                'lockedFields' => ['affectation_projet_id'],
                'affectationProjets' => $affectationProjets ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatsRealisationProjets' => $etatsRealisationProjets ?? collect(),
                'realisationProjetPermissions' => $realisationProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'affectationQcmProjets'" x-cloak>
            @include('PkgQcm::affectationQcmProjet._index', [
                'isMany' => true,
                'channel' => 'affectationProjet.affectationQcmProjets',
                'modalIdPrefix' => 'affectationProjet-affectationQcmProjets',
                'includeModals' => false,
                'lockedFields' => ['affectation_projet_id'],
                'qcms' => $qcms ?? collect(),
                'affectationProjets' => $affectationProjets ?? collect(),
                'affectationQcmProjetPermissions' => $affectationQcmProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'tacheAffectations'" x-cloak>
            @include('PkgRealisationTache::tacheAffectation._index', [
                'isMany' => true,
                'channel' => 'affectationProjet.tacheAffectations',
                'modalIdPrefix' => 'affectationProjet-tacheAffectations',
                'includeModals' => false,
                'lockedFields' => ['affectation_projet_id'],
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
            unset($this->sections['affectationProjet-form']);
        }, $__env, $__env))();
    }
@endphp
