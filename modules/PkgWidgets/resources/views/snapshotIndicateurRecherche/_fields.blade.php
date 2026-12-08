{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'snapshotIndicateurRecherche';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'snapshotIndicateurRecherche',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgWidgets::snapshotIndicateurRecherche.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgWidgets::snapshotIndicateurRecherche.singular'),
        'bulkTitlePrefix' => __('PkgWidgets::snapshotIndicateurRecherche.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'snapshotIndicateurRecherche_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'code_indicateur' => '',
            'widget_reference' => '',
            'periode_label' => '',
            'date_capture' => '',
            'valeur_calculee' => '',
            'donnees_detail_json' => '',
            'taille_echantillon' => '',
            'regle_appliquee' => '',
            'etat_donnee' => '',
            'annee_formation_id' => '',
            'filiere_id' => '',
            'groupe_id' => '',
            'projet_id' => '',
        ],
        'urls' => [
            'store' => route('snapshotIndicateurRecherches.store'),
            'update' => route('snapshotIndicateurRecherches.update', ['snapshotIndicateurRecherche' => ':id']),
            'show' => route('snapshotIndicateurRecherches.show', ['snapshotIndicateurRecherche' => ':id']),
            'bulkUpdate' => route('snapshotIndicateurRecherches.bulkUpdate'),
            'dataCalcul' => route('snapshotIndicateurRecherches.dataCalcul'),
        ],
    ];
@endphp

@section('snapshotIndicateurRecherche-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('code_indicateur')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="code_indicateur"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_code_indicateur"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_code_indicateur">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.code_indicateur')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_code_indicateur"
                            name="code_indicateur"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.code_indicateur }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgWidgets::snapshotIndicateurRecherche.code_indicateur') }}"
                            x-model="form.code_indicateur"
                            @input="markBulkField('code_indicateur')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.code_indicateur" x-text="errors.code_indicateur?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('widget_reference')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="widget_reference"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_widget_reference"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_widget_reference">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.widget_reference')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_widget_reference"
                            name="widget_reference"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.widget_reference }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgWidgets::snapshotIndicateurRecherche.widget_reference') }}"
                            x-model="form.widget_reference"
                            @input="markBulkField('widget_reference')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.widget_reference" x-text="errors.widget_reference?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('periode_label')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="periode_label"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_periode_label"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_periode_label">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.periode_label')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_periode_label"
                            name="periode_label"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.periode_label }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgWidgets::snapshotIndicateurRecherche.periode_label') }}"
                            x-model="form.periode_label"
                            @input="markBulkField('periode_label')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.periode_label" x-text="errors.periode_label?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('date_capture')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="date_capture"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_date_capture"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_date_capture">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.date_capture')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_capture"
                            name="date_capture"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_capture }"
                            :required="mode !== 'bulk'"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_capture"
                            @input="markBulkField('date_capture')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_capture" x-text="errors.date_capture?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('valeur_calculee')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="valeur_calculee"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_valeur_calculee"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_valeur_calculee">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.valeur_calculee')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_valeur_calculee"
                            name="valeur_calculee"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.valeur_calculee }"
                            placeholder="{{ __('PkgWidgets::snapshotIndicateurRecherche.valeur_calculee') }}"
                            x-model="form.valeur_calculee"
                            @input="markBulkField('valeur_calculee')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.valeur_calculee" x-text="errors.valeur_calculee?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('donnees_detail_json')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="donnees_detail_json"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_donnees_detail_json"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_donnees_detail_json">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.donnees_detail_json')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_donnees_detail_json"
                            name="donnees_detail_json"
                            rows="4"
                            class="form-control font-monospace"
                            :class="{ 'is-invalid': errors.donnees_detail_json }"
                            x-model="form.donnees_detail_json"
                            @input="markBulkField('donnees_detail_json')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.donnees_detail_json" x-text="errors.donnees_detail_json?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('taille_echantillon')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="taille_echantillon"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_taille_echantillon"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_taille_echantillon">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.taille_echantillon')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_taille_echantillon"
                            name="taille_echantillon"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.taille_echantillon }"
                            placeholder="{{ __('PkgWidgets::snapshotIndicateurRecherche.taille_echantillon') }}"
                            x-model="form.taille_echantillon"
                            @input="markBulkField('taille_echantillon')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.taille_echantillon" x-text="errors.taille_echantillon?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('regle_appliquee')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="regle_appliquee"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_regle_appliquee"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_regle_appliquee">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.regle_appliquee')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_regle_appliquee"
                            name="regle_appliquee"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.regle_appliquee }"
                            :required="mode !== 'bulk'"
                            x-model="form.regle_appliquee"
                            @input="markBulkField('regle_appliquee')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.regle_appliquee" x-text="errors.regle_appliquee?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('etat_donnee')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="etat_donnee"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_etat_donnee"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_etat_donnee">
                            {{ ucfirst(__('PkgWidgets::snapshotIndicateurRecherche.etat_donnee')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_etat_donnee"
                            name="etat_donnee"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.etat_donnee }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgWidgets::snapshotIndicateurRecherche.etat_donnee') }}"
                            x-model="form.etat_donnee"
                            @input="markBulkField('etat_donnee')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.etat_donnee" x-text="errors.etat_donnee?.[0]"></div>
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
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_groupe_id"
                            name="groupe_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.groupe_id }"
                            :disabled="isLocked('groupe_id')"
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
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_projet_id"
                            name="projet_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.projet_id }"
                            :disabled="isLocked('projet_id')"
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
</div>
@show
