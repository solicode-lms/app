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
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-tasks mr-1"></i> {{ __('PkgCreationTache::tache.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'realisationTaches' }"
                   @click.prevent="activeTab = 'realisationTaches'">
                    <i class="fas fa-laptop-code mr-1"></i> {{ __('PkgRealisationTache::realisationTache.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'tacheAffectations' }"
                   @click.prevent="activeTab = 'tacheAffectations'">
                    <i class="fas fa-table mr-1"></i> {{ __('PkgRealisationTache::tacheAffectation.plural') }}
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

                <h6 class="debut-groupe-title text-info">{{ __('Informations Principales') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-2" x-show="canEditField('ordre')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="ordre"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_ordre"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_ordre">
                            {{ ucfirst(__('PkgCreationTache::tache.ordre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre, 'bg-light': isReadOnly('ordre') }"
                            :readonly="isReadOnly('ordre')"
                            :disabled="isLocked('ordre')"
                            placeholder="{{ __('PkgCreationTache::tache.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-2" x-show="canEditField('priorite')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="priorite"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_priorite"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_priorite">
                            {{ ucfirst(__('PkgCreationTache::tache.priorite')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_priorite"
                            name="priorite"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.priorite, 'bg-light': isReadOnly('priorite') }"
                            :readonly="isReadOnly('priorite')"
                            :disabled="isLocked('priorite')"
                            placeholder="{{ __('PkgCreationTache::tache.priorite') }}"
                            x-model="form.priorite"
                            @input="markBulkField('priorite')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.priorite" x-text="errors.priorite?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('titre')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="titre"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_titre"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_titre">
                            {{ ucfirst(__('PkgCreationTache::tache.titre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre"
                            name="titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre, 'bg-light': isReadOnly('titre') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('titre')"
                            :disabled="isLocked('titre')"
                            placeholder="{{ __('PkgCreationTache::tache.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('projet_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('projet_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="projet_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_projet_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_projet_id">
                            {{ ucfirst(__('PkgCreationProjet::projet.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_projet_id"
                            name="projet_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.projet_id, 'bg-light': isReadOnly('projet_id') }"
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
                        <div class="invalid-feedback d-block" x-show="errors.projet_id" x-text="errors.projet_id?.[0]"></div>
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
                            {{ ucfirst(__('PkgCreationTache::tache.description')) }}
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




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Pédagogie') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_live_coding_task')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_live_coding_task"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_live_coding_task"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_live_coding_task">
                            {{ ucfirst(__('PkgCreationTache::tache.is_live_coding_task')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_live_coding_task') }"
                                id="{{ $modalIdPrefix }}_is_live_coding_task"
                                name="is_live_coding_task"
                                :disabled="isLocked('is_live_coding_task') || isReadOnly('is_live_coding_task')"
                                x-model="form.is_live_coding_task"
                                @change="markBulkField('is_live_coding_task')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_live_coding_task" x-text="form.is_live_coding_task ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_live_coding_task" x-text="errors.is_live_coding_task?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('chapitre_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('chapitre_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="chapitre_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_chapitre_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_chapitre_id">
                            {{ ucfirst(__('PkgCompetences::chapitre.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_chapitre_id"
                            name="chapitre_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.chapitre_id, 'bg-light': isReadOnly('chapitre_id') }"
                            :disabled="isLocked('chapitre_id') || isReadOnly('chapitre_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($chapitres ?? collect()) as $chapitre)
                                <option value="{{ $chapitre->id }}">
                                    {{ $chapitre }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.chapitre_id" x-text="errors.chapitre_id?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Évaluation') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('note')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="note"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_note"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_note">
                            {{ ucfirst(__('PkgCreationTache::tache.note')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_note"
                            name="note"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.note, 'bg-light': isReadOnly('note') }"
                            :readonly="isReadOnly('note')"
                            :disabled="isLocked('note')"
                            placeholder="{{ __('PkgCreationTache::tache.note') }}"
                            x-model="form.note"
                            @input="markBulkField('note')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.note" x-text="errors.note?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('phase_evaluation_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('phase_evaluation_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="phase_evaluation_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_phase_evaluation_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_phase_evaluation_id">
                            {{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_phase_evaluation_id"
                            name="phase_evaluation_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.phase_evaluation_id, 'bg-light': isReadOnly('phase_evaluation_id') }"
                            :disabled="isLocked('phase_evaluation_id') || isReadOnly('phase_evaluation_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($phaseEvaluations ?? collect()) as $phaseEvaluation)
                                <option value="{{ $phaseEvaluation->id }}">
                                    {{ $phaseEvaluation }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.phase_evaluation_id" x-text="errors.phase_evaluation_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('livrables')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="livrables"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_livrables"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_livrables">
                            {{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_livrables"
                            name="livrables[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.livrables, 'bg-light': isReadOnly('livrables') }"
                            :disabled="isLocked('livrables') || isReadOnly('livrables')"
                            multiple="multiple"
                        >
                            @foreach(($livrables ?? collect()) as $livrable)
                                <option value="{{ $livrable->id }}">
                                    {{ $livrable }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.livrables" x-text="errors.livrables?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('mobilisation_ua_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('mobilisation_ua_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="mobilisation_ua_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_mobilisation_ua_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_mobilisation_ua_id">
                            {{ ucfirst(__('PkgCreationProjet::mobilisationUa.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_mobilisation_ua_id"
                            name="mobilisation_ua_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.mobilisation_ua_id, 'bg-light': isReadOnly('mobilisation_ua_id') }"
                            :disabled="isLocked('mobilisation_ua_id') || isReadOnly('mobilisation_ua_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($mobilisationUas ?? collect()) as $mobilisationUa)
                                <option value="{{ $mobilisationUa->id }}">
                                    {{ $mobilisationUa }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.mobilisation_ua_id" x-text="errors.mobilisation_ua_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('projet_origine_note_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('projet_origine_note_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="projet_origine_note_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_projet_origine_note_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_projet_origine_note_id">
                            {{ ucfirst(__('PkgCreationProjet::projet.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_projet_origine_note_id"
                            name="projet_origine_note_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.projet_origine_note_id, 'bg-light': isReadOnly('projet_origine_note_id') }"
                            :disabled="isLocked('projet_origine_note_id') || isReadOnly('projet_origine_note_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($projetOrigineNotes ?? collect()) as $projet)
                                <option value="{{ $projet->id }}">
                                    {{ $projet }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.projet_origine_note_id" x-text="errors.projet_origine_note_id?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Planification') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('dateDebut')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="dateDebut"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_dateDebut"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_dateDebut">
                            {{ ucfirst(__('PkgCreationTache::tache.dateDebut')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_dateDebut"
                            name="dateDebut"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.dateDebut, 'bg-light': isReadOnly('dateDebut') }"
                            :readonly="isReadOnly('dateDebut')"
                            :disabled="isLocked('dateDebut')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.dateDebut"
                            @input="markBulkField('dateDebut')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.dateDebut" x-text="errors.dateDebut?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('dateFin')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="dateFin"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_dateFin"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_dateFin">
                            {{ ucfirst(__('PkgCreationTache::tache.dateFin')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_dateFin"
                            name="dateFin"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.dateFin, 'bg-light': isReadOnly('dateFin') }"
                            :readonly="isReadOnly('dateFin')"
                            :disabled="isLocked('dateFin')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.dateFin"
                            @input="markBulkField('dateFin')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.dateFin" x-text="errors.dateFin?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('equipe_projet_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('equipe_projet_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="equipe_projet_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_equipe_projet_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_equipe_projet_id">
                            {{ ucfirst(__('PkgCreationProjet::equipeProjet.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_equipe_projet_id"
                            name="equipe_projet_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.equipe_projet_id, 'bg-light': isReadOnly('equipe_projet_id') }"
                            :disabled="isLocked('equipe_projet_id') || isReadOnly('equipe_projet_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($equipeProjets ?? collect()) as $equipeProjet)
                                <option value="{{ $equipeProjet->id }}" data-color="{{ $equipeProjet->sysColor?->hex }}">
                                    {{ $equipeProjet }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.equipe_projet_id" x-text="errors.equipe_projet_id?.[0]"></div>
                    </div>




                </div>
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('seuil_live_coding')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="seuil_live_coding"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_seuil_live_coding"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_seuil_live_coding">
                            {{ ucfirst(__('PkgCreationTache::tache.seuil_live_coding')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_seuil_live_coding"
                            name="seuil_live_coding"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.seuil_live_coding, 'bg-light': isReadOnly('seuil_live_coding') }"
                            :readonly="isReadOnly('seuil_live_coding')"
                            :disabled="isLocked('seuil_live_coding')"
                            placeholder="{{ __('PkgCreationTache::tache.seuil_live_coding') }}"
                            x-model="form.seuil_live_coding"
                            @input="markBulkField('seuil_live_coding')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.seuil_live_coding" x-text="errors.seuil_live_coding?.[0]"></div>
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

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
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

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['tache-form']);
        }, $__env, $__env))();
    }
@endphp
