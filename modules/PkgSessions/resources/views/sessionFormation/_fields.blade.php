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
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::sessionFormation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::sessionFormation.singular'),
        'bulkTitlePrefix' => __('PkgSessions::sessionFormation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'sessionFormation_ids',
        'lockedFields' => $lockedFields,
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
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-map mr-1"></i> {{ __('PkgSessions::sessionFormation.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'alignementUas' }"
                   @click.prevent="activeTab = 'alignementUas'">
                    <i class="fas fa-road mr-1"></i> {{ __('PkgSessions::alignementUa.plural') }}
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

                <h6 class="debut-groupe-title text-info">{{ __('Informations générales') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-10" x-show="canEditField('titre')">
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
                            {{ ucfirst(__('PkgSessions::sessionFormation.titre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre"
                            name="titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgSessions::sessionFormation.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('remarques')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="remarques"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_remarques"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_remarques">
                            {{ ucfirst(__('PkgSessions::sessionFormation.remarques')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_remarques"
                            name="remarques"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.remarques }"
                            x-model="form.remarques"
                            @input="markBulkField('remarques')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.remarques" x-text="errors.remarques?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Prototype') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('titre_prototype')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="titre_prototype"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_titre_prototype"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_titre_prototype">
                            {{ ucfirst(__('PkgSessions::sessionFormation.titre_prototype')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre_prototype"
                            name="titre_prototype"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre_prototype }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgSessions::sessionFormation.titre_prototype') }}"
                            x-model="form.titre_prototype"
                            @input="markBulkField('titre_prototype')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre_prototype" x-text="errors.titre_prototype?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('description_prototype')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="description_prototype"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_description_prototype"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_description_prototype">
                            {{ ucfirst(__('PkgSessions::sessionFormation.description_prototype')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_description_prototype"
                            name="description_prototype"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.description_prototype }"
                            :required="mode !== 'bulk'"
                            x-model="form.description_prototype"
                            @input="markBulkField('description_prototype')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.description_prototype" x-text="errors.description_prototype?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('contraintes_prototype')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="contraintes_prototype"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_contraintes_prototype"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_contraintes_prototype">
                            {{ ucfirst(__('PkgSessions::sessionFormation.contraintes_prototype')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_contraintes_prototype"
                            name="contraintes_prototype"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.contraintes_prototype }"
                            x-model="form.contraintes_prototype"
                            @input="markBulkField('contraintes_prototype')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.contraintes_prototype" x-text="errors.contraintes_prototype?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Projet') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('titre_projet')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="titre_projet"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_titre_projet"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_titre_projet">
                            {{ ucfirst(__('PkgSessions::sessionFormation.titre_projet')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre_projet"
                            name="titre_projet"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre_projet }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgSessions::sessionFormation.titre_projet') }}"
                            x-model="form.titre_projet"
                            @input="markBulkField('titre_projet')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre_projet" x-text="errors.titre_projet?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('description_projet')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="description_projet"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_description_projet"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_description_projet">
                            {{ ucfirst(__('PkgSessions::sessionFormation.description_projet')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_description_projet"
                            name="description_projet"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.description_projet }"
                            :required="mode !== 'bulk'"
                            x-model="form.description_projet"
                            @input="markBulkField('description_projet')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.description_projet" x-text="errors.description_projet?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('contraintes_projet')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="contraintes_projet"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_contraintes_projet"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_contraintes_projet">
                            {{ ucfirst(__('PkgSessions::sessionFormation.contraintes_projet')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_contraintes_projet"
                            name="contraintes_projet"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.contraintes_projet }"
                            x-model="form.contraintes_projet"
                            @input="markBulkField('contraintes_projet')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.contraintes_projet" x-text="errors.contraintes_projet?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Objectifs pédagogiques') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-12" x-show="canEditField('objectifs_pedagogique')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="objectifs_pedagogique"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_objectifs_pedagogique"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_objectifs_pedagogique">
                            {{ ucfirst(__('PkgSessions::sessionFormation.objectifs_pedagogique')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_objectifs_pedagogique"
                            name="objectifs_pedagogique"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.objectifs_pedagogique }"
                            :required="mode !== 'bulk'"
                            x-model="form.objectifs_pedagogique"
                            @input="markBulkField('objectifs_pedagogique')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.objectifs_pedagogique" x-text="errors.objectifs_pedagogique?.[0]"></div>
                    </div>




                </div>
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
                            {{ ucfirst(__('PkgSessions::sessionFormation.ordre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgSessions::sessionFormation.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('code')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="code"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_code"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_code">
                            {{ ucfirst(__('PkgSessions::sessionFormation.code')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_code"
                            name="code"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.code }"
                            placeholder="{{ __('PkgSessions::sessionFormation.code') }}"
                            x-model="form.code"
                            @input="markBulkField('code')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.code" x-text="errors.code?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('thematique')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="thematique"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_thematique"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_thematique">
                            {{ ucfirst(__('PkgSessions::sessionFormation.thematique')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_thematique"
                            name="thematique"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.thematique }"
                            placeholder="{{ __('PkgSessions::sessionFormation.thematique') }}"
                            x-model="form.thematique"
                            @input="markBulkField('thematique')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.thematique" x-text="errors.thematique?.[0]"></div>
                    </div>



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
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_filiere_id"
                            name="filiere_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.filiere_id }"
                            :disabled="isLocked('filiere_id')"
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
                            {{ ucfirst(__('PkgSessions::sessionFormation.date_debut')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_debut"
                            name="date_debut"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_debut }"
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
                            {{ ucfirst(__('PkgSessions::sessionFormation.date_fin')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_fin"
                            name="date_fin"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_fin }"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_fin"
                            @input="markBulkField('date_fin')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('jour_feries_vacances')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="jour_feries_vacances"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_jour_feries_vacances"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_jour_feries_vacances">
                            {{ ucfirst(__('PkgSessions::sessionFormation.jour_feries_vacances')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_jour_feries_vacances"
                            name="jour_feries_vacances"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.jour_feries_vacances }"
                            x-model="form.jour_feries_vacances"
                            @input="markBulkField('jour_feries_vacances')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.jour_feries_vacances" x-text="errors.jour_feries_vacances?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('annee_formation_id')">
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
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_annee_formation_id"
                            name="annee_formation_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.annee_formation_id }"
                            :disabled="isLocked('annee_formation_id')"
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




                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()" :disabled="submitting">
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

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
