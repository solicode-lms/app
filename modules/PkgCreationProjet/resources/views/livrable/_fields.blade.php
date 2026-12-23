{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'livrable';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'livrable',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCreationProjet::livrable.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCreationProjet::livrable.singular'),
        'bulkTitlePrefix' => __('PkgCreationProjet::livrable.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'livrable_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'localStorageKey' => 'gapp_defaults_livrable',
        'defaultFields' => [
            'nature_livrable_id' => '',
            'titre' => '',
            'projet_id' => '',
            'description' => '',
            'is_affichable_seulement_par_formateur' => false,
            'taches' => [],
        ],
        'urls' => [
            'store' => route('livrables.store'),
            'update' => route('livrables.update', ['livrable' => ':id']),
            'show' => route('livrables.show', ['livrable' => ':id']),
            'bulkUpdate' => route('livrables.bulkUpdate'),
            'dataCalcul' => route('livrables.dataCalcul'),
        ],
    ];
@endphp

@section('livrable-form')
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('nature_livrable_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('nature_livrable_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="nature_livrable_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_nature_livrable_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_nature_livrable_id">
                            {{ ucfirst(__('PkgCreationProjet::natureLivrable.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_nature_livrable_id"
                            name="nature_livrable_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.nature_livrable_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('nature_livrable_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($natureLivrables ?? collect()) as $natureLivrable)
                                <option value="{{ $natureLivrable->id }}">
                                    {{ $natureLivrable }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.nature_livrable_id" x-text="errors.nature_livrable_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('titre')">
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
                            {{ ucfirst(__('PkgCreationProjet::livrable.titre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre"
                            name="titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgCreationProjet::livrable.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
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
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_projet_id"
                            name="projet_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.projet_id }"
                            :required="mode !== 'bulk'"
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
                            {{ ucfirst(__('PkgCreationProjet::livrable.description')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_description"
                            name="description"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.description }"
                            x-model="form.description"
                            @input="markBulkField('description')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.description" x-text="errors.description?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_affichable_seulement_par_formateur')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_affichable_seulement_par_formateur"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_affichable_seulement_par_formateur"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_affichable_seulement_par_formateur">
                            {{ ucfirst(__('PkgCreationProjet::livrable.is_affichable_seulement_par_formateur')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                id="{{ $modalIdPrefix }}_is_affichable_seulement_par_formateur"
                                name="is_affichable_seulement_par_formateur"
                                x-model="form.is_affichable_seulement_par_formateur"
                                @change="markBulkField('is_affichable_seulement_par_formateur')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_affichable_seulement_par_formateur" x-text="form.is_affichable_seulement_par_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_affichable_seulement_par_formateur" x-text="errors.is_affichable_seulement_par_formateur?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('taches')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="taches"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_taches"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_taches">
                            {{ ucfirst(__('PkgCreationTache::tache.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_taches"
                            name="taches[]"
                            class="form-control select2"
                            multiple="multiple"
                        >
                            @foreach(($taches ?? collect()) as $tache)
                                <option value="{{ $tache->id }}">
                                    {{ $tache }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.taches" x-text="errors.taches?.[0]"></div>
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
