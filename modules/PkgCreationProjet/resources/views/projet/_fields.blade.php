{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'projet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'projet',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'projet.affectationProjets',
                'foreignKey' => 'projet_id',
                'tab' => 'affectationProjets',
            ],
            [
                'channel' => 'projet.mobilisationUas',
                'foreignKey' => 'projet_id',
                'tab' => 'mobilisationUas',
            ],
            [
                'channel' => 'projet.equipeProjets',
                'foreignKey' => 'projet_id',
                'tab' => 'equipeProjets',
            ],
            [
                'channel' => 'projet.taches',
                'foreignKey' => 'projet_id',
                'tab' => 'taches',
            ],
            [
                'channel' => 'projet.livrables',
                'foreignKey' => 'projet_id',
                'tab' => 'livrables',
            ],
            [
                'channel' => 'projet.resources',
                'foreignKey' => 'projet_id',
                'tab' => 'resources',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCreationProjet::projet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCreationProjet::projet.singular'),
        'bulkTitlePrefix' => __('PkgCreationProjet::projet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'projet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => ['filiere_id', 'groupe_id', 'session_formation_id'],
        'readOnlyFields' => [],
        'computedFields' => [
            'session_formation_id' => ['targets' => ['titre', 'travail_a_faire', 'critere_de_travail']],
        ],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'localStorageKey' => 'gapp_defaults_projet',
        'localStorageFields' => ['is_auto_insert_chapitres', 'is_auto_calcule_note_realisation'],
        'defaultFields' => [
            'filiere_id' => '',
            'ordre' => '',
            'groupe_id' => '',
            'session_formation_id' => '',
            'titre' => '',
            'travail_a_faire' => '',
            'critere_de_travail' => '',
            'formateur_id' => '',
            'is_auto_insert_chapitres' => false,
            'is_auto_calcule_note_realisation' => false,
        ],
        'urls' => [
            'store' => route('projets.store'),
            'update' => route('projets.update', ['projet' => ':id']),
            'show' => route('projets.show', ['projet' => ':id']),
            'bulkUpdate' => route('projets.bulkUpdate'),
            'dataCalcul' => route('projets.dataCalcul'),
        ],
    ];
@endphp

@section('projet-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-rocket mr-1"></i> {{ __('PkgCreationProjet::projet.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'affectationProjets' }"
                   @click.prevent="activeTab = 'affectationProjets'">
                    <i class="fas fa-calendar-check mr-1"></i> {{ __('PkgRealisationProjets::affectationProjet.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'mobilisationUas' }"
                   @click.prevent="activeTab = 'mobilisationUas'">
                    <i class="fas  fa-seedling mr-1"></i> {{ __('PkgCreationProjet::mobilisationUa.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'equipeProjets' }"
                   @click.prevent="activeTab = 'equipeProjets'">
                    <i class="fas fa-users mr-1"></i> {{ __('PkgCreationProjet::equipeProjet.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'taches' }"
                   @click.prevent="activeTab = 'taches'">
                    <i class="fas fa-tasks mr-1"></i> {{ __('PkgCreationTache::tache.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'livrables' }"
                   @click.prevent="activeTab = 'livrables'">
                    <i class="fas fa-file-alt mr-1"></i> {{ __('PkgCreationProjet::livrable.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'resources' }"
                   @click.prevent="activeTab = 'resources'">
                    <i class="fas fa-book mr-1"></i> {{ __('PkgCreationProjet::resource.plural') }}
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('filiere_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('filiere_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="filiere_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_filiere_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_filiere_id">
                            {{ ucfirst(__('PkgFormation::filiere.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_filiere_id"
                            name="filiere_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.filiere_id, 'bg-light': isReadOnly('filiere_id') }"
                            :required="mode !== 'bulk'"
                            data-target-dynamic-dropdown="#session_formation_id, #groupe_id"
                            data-target-dynamic-dropdown-api-url="{{ route('sessionFormations.getData') . ',' . route('groupes.getData') }}"
                            data-target-dynamic-dropdown-filter="filiere_id, filiere_id"
                            :disabled="isLocked('filiere_id') || isReadOnly('filiere_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($filieres ?? collect()) as $filiere)
                                <option value="{{ $filiere->id }}">
                                    {{ $filiere }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.filiere_id" x-text="errors.filiere_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('ordre')">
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
                            {{ ucfirst(__('PkgCreationProjet::projet.ordre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre, 'bg-light': isReadOnly('ordre') }"
                            :readonly="isReadOnly('ordre')"
                            :disabled="isLocked('ordre')"
                            placeholder="{{ __('PkgCreationProjet::projet.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('session_formation_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('session_formation_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="session_formation_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_session_formation_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_session_formation_id">
                            {{ ucfirst(__('PkgSessions::sessionFormation.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_session_formation_id"
                            name="session_formation_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.session_formation_id, 'bg-light': isReadOnly('session_formation_id') }"
                            :disabled="isLocked('session_formation_id') || isReadOnly('session_formation_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($sessionFormations ?? collect()) as $sessionFormation)
                                <option value="{{ $sessionFormation->id }}">
                                    {{ $sessionFormation }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.session_formation_id" x-text="errors.session_formation_id?.[0]"></div>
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
                            {{ ucfirst(__('PkgCreationProjet::projet.titre')) }}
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
                            placeholder="{{ __('PkgCreationProjet::projet.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('travail_a_faire')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="travail_a_faire"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_travail_a_faire"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_travail_a_faire">
                            {{ ucfirst(__('PkgCreationProjet::projet.travail_a_faire')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_travail_a_faire"
                            name="travail_a_faire"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.travail_a_faire, 'bg-light': isReadOnly('travail_a_faire') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('travail_a_faire')"
                            :disabled="isLocked('travail_a_faire')"
                            x-model="form.travail_a_faire"
                            @input="markBulkField('travail_a_faire')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.travail_a_faire" x-text="errors.travail_a_faire?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('critere_de_travail')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="critere_de_travail"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_critere_de_travail"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_critere_de_travail">
                            {{ ucfirst(__('PkgCreationProjet::projet.critere_de_travail')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_critere_de_travail"
                            name="critere_de_travail"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.critere_de_travail, 'bg-light': isReadOnly('critere_de_travail') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('critere_de_travail')"
                            :disabled="isLocked('critere_de_travail')"
                            x-model="form.critere_de_travail"
                            @input="markBulkField('critere_de_travail')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.critere_de_travail" x-text="errors.critere_de_travail?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('formateur_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('formateur_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="formateur_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_formateur_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_formateur_id">
                            {{ ucfirst(__('PkgFormation::formateur.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_formateur_id"
                            name="formateur_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.formateur_id, 'bg-light': isReadOnly('formateur_id') }"
                            :disabled="isLocked('formateur_id') || isReadOnly('formateur_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($formateurs ?? collect()) as $formateur)
                                <option value="{{ $formateur->id }}">
                                    {{ $formateur }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.formateur_id" x-text="errors.formateur_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_auto_insert_chapitres')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_auto_insert_chapitres"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_auto_insert_chapitres"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_auto_insert_chapitres">
                            {{ ucfirst(__('PkgCreationProjet::projet.is_auto_insert_chapitres')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_auto_insert_chapitres') }"
                                id="{{ $modalIdPrefix }}_is_auto_insert_chapitres"
                                name="is_auto_insert_chapitres"
                                :disabled="isLocked('is_auto_insert_chapitres') || isReadOnly('is_auto_insert_chapitres')"
                                x-model="form.is_auto_insert_chapitres"
                                @change="markBulkField('is_auto_insert_chapitres')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_auto_insert_chapitres" x-text="form.is_auto_insert_chapitres ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_auto_insert_chapitres" x-text="errors.is_auto_insert_chapitres?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_auto_calcule_note_realisation')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_auto_calcule_note_realisation"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_auto_calcule_note_realisation"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_auto_calcule_note_realisation">
                            {{ ucfirst(__('PkgCreationProjet::projet.is_auto_calcule_note_realisation')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_auto_calcule_note_realisation') }"
                                id="{{ $modalIdPrefix }}_is_auto_calcule_note_realisation"
                                name="is_auto_calcule_note_realisation"
                                :disabled="isLocked('is_auto_calcule_note_realisation') || isReadOnly('is_auto_calcule_note_realisation')"
                                x-model="form.is_auto_calcule_note_realisation"
                                @change="markBulkField('is_auto_calcule_note_realisation')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_auto_calcule_note_realisation" x-text="form.is_auto_calcule_note_realisation ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_auto_calcule_note_realisation" x-text="errors.is_auto_calcule_note_realisation?.[0]"></div>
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
        <div x-show="mode === 'edit' && activeTab === 'affectationProjets'" x-cloak>
            @include('PkgRealisationProjets::affectationProjet._index', [
                'isMany' => true,
                'channel' => 'projet.affectationProjets',
                'modalIdPrefix' => 'projet-affectationProjets',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'projets' => $projets ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'evaluateurs' => $evaluateurs ?? collect(),
                'affectationProjetPermissions' => $affectationProjetPermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'mobilisationUas'" x-cloak>
            @include('PkgCreationProjet::mobilisationUa._index', [
                'isMany' => true,
                'channel' => 'projet.mobilisationUas',
                'modalIdPrefix' => 'projet-mobilisationUas',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'projets' => $projets ?? collect(),
                'mobilisationUaPermissions' => $mobilisationUaPermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'equipeProjets'" x-cloak>
            @include('PkgCreationProjet::equipeProjet._index', [
                'isMany' => true,
                'channel' => 'projet.equipeProjets',
                'modalIdPrefix' => 'projet-equipeProjets',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'sysColors' => $sysColors ?? collect(),
                'projets' => $projets ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'equipeProjetPermissions' => $equipeProjetPermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'taches'" x-cloak>
            @include('PkgCreationTache::tache._index', [
                'isMany' => true,
                'channel' => 'projet.taches',
                'modalIdPrefix' => 'projet-taches',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'projets' => $projets ?? collect(),
                'equipeProjets' => $equipeProjets ?? collect(),
                'phaseProjets' => $phaseProjets ?? collect(),
                'phaseEvaluations' => $phaseEvaluations ?? collect(),
                'chapitres' => $chapitres ?? collect(),
                'mobilisationUas' => $mobilisationUas ?? collect(),
                'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
                'livrables' => $livrables ?? collect(),
                'tachePermissions' => $tachePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'livrables'" x-cloak>
            @include('PkgCreationProjet::livrable._index', [
                'isMany' => true,
                'channel' => 'projet.livrables',
                'modalIdPrefix' => 'projet-livrables',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'natureLivrables' => $natureLivrables ?? collect(),
                'projets' => $projets ?? collect(),
                'taches' => $taches ?? collect(),
                'livrablePermissions' => $livrablePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'resources'" x-cloak>
            @include('PkgCreationProjet::resource._index', [
                'isMany' => true,
                'channel' => 'projet.resources',
                'modalIdPrefix' => 'projet-resources',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'projets' => $projets ?? collect(),
                'resourcePermissions' => $resourcePermissions ?? ($permissions ?? []),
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
            unset($this->sections['projet-form']);
        }, $__env, $__env))();
    }
@endphp
