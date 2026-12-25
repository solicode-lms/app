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
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-calendar-check mr-1"></i> {{ __('PkgRealisationProjets::affectationProjet.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'realisationProjets' }"
                   @click.prevent="activeTab = 'realisationProjets'">
                    <i class="fas fa-laptop mr-1"></i> {{ __('PkgRealisationProjets::realisationProjet.plural') }}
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

                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('projet_id')">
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('groupe_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('groupe_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="groupe_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_groupe_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_groupe_id">
                            {{ ucfirst(__('PkgApprenants::groupe.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_groupe_id"
                            name="groupe_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.groupe_id, 'bg-light': isReadOnly('groupe_id') }"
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
                        <div class="invalid-feedback d-block" x-show="errors.groupe_id" x-text="errors.groupe_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-3" x-show="canEditField('annee_formation_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('annee_formation_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="annee_formation_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_annee_formation_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_annee_formation_id">
                            {{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_annee_formation_id"
                            name="annee_formation_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.annee_formation_id, 'bg-light': isReadOnly('annee_formation_id') }"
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
                        <div class="invalid-feedback d-block" x-show="errors.annee_formation_id" x-text="errors.annee_formation_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('date_debut')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="date_debut"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_date_debut"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_date_debut">
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.date_debut')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_debut"
                            name="date_debut"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_debut, 'bg-light': isReadOnly('date_debut') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('date_debut')"
                            :disabled="isLocked('date_debut')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_debut"
                            @input="markBulkField('date_debut')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_debut" x-text="errors.date_debut?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('date_fin')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="date_fin"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_date_fin"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_date_fin">
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.date_fin')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_fin"
                            name="date_fin"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_fin, 'bg-light': isReadOnly('date_fin') }"
                            :readonly="isReadOnly('date_fin')"
                            :disabled="isLocked('date_fin')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_fin"
                            @input="markBulkField('date_fin')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('seuil_blocage_minutes')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="seuil_blocage_minutes"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_seuil_blocage_minutes"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_seuil_blocage_minutes">
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.seuil_blocage_minutes')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_seuil_blocage_minutes"
                            name="seuil_blocage_minutes"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.seuil_blocage_minutes, 'bg-light': isReadOnly('seuil_blocage_minutes') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('seuil_blocage_minutes')"
                            :disabled="isLocked('seuil_blocage_minutes')"
                            placeholder="{{ __('PkgRealisationProjets::affectationProjet.seuil_blocage_minutes') }}"
                            x-model="form.seuil_blocage_minutes"
                            @input="markBulkField('seuil_blocage_minutes')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.seuil_blocage_minutes" x-text="errors.seuil_blocage_minutes?.[0]"></div>
                    </div>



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
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.seuil_live_coding')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_seuil_live_coding"
                            name="seuil_live_coding"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.seuil_live_coding, 'bg-light': isReadOnly('seuil_live_coding') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('seuil_live_coding')"
                            :disabled="isLocked('seuil_live_coding')"
                            placeholder="{{ __('PkgRealisationProjets::affectationProjet.seuil_live_coding') }}"
                            x-model="form.seuil_live_coding"
                            @input="markBulkField('seuil_live_coding')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.seuil_live_coding" x-text="errors.seuil_live_coding?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('echelle_note_cible')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="echelle_note_cible"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_echelle_note_cible"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_echelle_note_cible">
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.echelle_note_cible')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_echelle_note_cible"
                            name="echelle_note_cible"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.echelle_note_cible, 'bg-light': isReadOnly('echelle_note_cible') }"
                            :readonly="isReadOnly('echelle_note_cible')"
                            :disabled="isLocked('echelle_note_cible')"
                            placeholder="{{ __('PkgRealisationProjets::affectationProjet.echelle_note_cible') }}"
                            x-model="form.echelle_note_cible"
                            @input="markBulkField('echelle_note_cible')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.echelle_note_cible" x-text="errors.echelle_note_cible?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('evaluateurs')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="evaluateurs"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_evaluateurs"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_evaluateurs">
                            {{ ucfirst(__('PkgEvaluateurs::evaluateur.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_evaluateurs"
                            name="evaluateurs[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.evaluateurs, 'bg-light': isReadOnly('evaluateurs') }"
                            :disabled="isLocked('evaluateurs') || isReadOnly('evaluateurs')"
                            multiple="multiple"
                        >
                            @foreach(($evaluateurs ?? collect()) as $evaluateur)
                                <option value="{{ $evaluateur->id }}">
                                    {{ $evaluateur }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.evaluateurs" x-text="errors.evaluateurs?.[0]"></div>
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
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.description')) }}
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
                'channel' => 'affectationProjet.tacheAffectations',
                'modalIdPrefix' => 'affectationProjet-tacheAffectations',
                'includeModals' => false,
                'lockedFields' => ['affectation_projet_id'],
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
            unset($this->sections['affectationProjet-form']);
        }, $__env, $__env))();
    }
@endphp
