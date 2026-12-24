{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'livrablesRealisation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'livrablesRealisation',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationProjets::livrablesRealisation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationProjets::livrablesRealisation.singular'),
        'bulkTitlePrefix' => __('PkgRealisationProjets::livrablesRealisation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'livrablesRealisation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'livrable_id' => '',
            'lien' => '',
            'titre' => '',
            'description' => '',
            'realisation_projet_id' => '',
        ],
        'urls' => [
            'store' => route('livrablesRealisations.store'),
            'update' => route('livrablesRealisations.update', ['livrablesRealisation' => ':id']),
            'show' => route('livrablesRealisations.show', ['livrablesRealisation' => ':id']),
            'bulkUpdate' => route('livrablesRealisations.bulkUpdate'),
            'dataCalcul' => route('livrablesRealisations.dataCalcul'),
        ],
    ];
@endphp

@section('livrablesRealisation-form')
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('livrable_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('livrable_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="livrable_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_livrable_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_livrable_id">
                            {{ ucfirst(__('PkgCreationProjet::livrable.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_livrable_id"
                            name="livrable_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.livrable_id, 'bg-light': isReadOnly('livrable_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('livrable_id') || isReadOnly('livrable_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($livrables ?? collect()) as $livrable)
                                <option value="{{ $livrable->id }}">
                                    {{ $livrable }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.livrable_id" x-text="errors.livrable_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('lien')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="lien"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_lien"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_lien">
                            {{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.lien')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_lien"
                            name="lien"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.lien, 'bg-light': isReadOnly('lien') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('lien')"
                            :disabled="isLocked('lien')"
                            placeholder="{{ __('PkgRealisationProjets::livrablesRealisation.lien') }}"
                            x-model="form.lien"
                            @input="markBulkField('lien')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.lien" x-text="errors.lien?.[0]"></div>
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
                            {{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.titre')) }}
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
                            placeholder="{{ __('PkgRealisationProjets::livrablesRealisation.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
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
                            {{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.description')) }}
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('realisation_projet_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('realisation_projet_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="realisation_projet_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_realisation_projet_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_realisation_projet_id">
                            {{ ucfirst(__('PkgRealisationProjets::realisationProjet.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_realisation_projet_id"
                            name="realisation_projet_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.realisation_projet_id, 'bg-light': isReadOnly('realisation_projet_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('realisation_projet_id') || isReadOnly('realisation_projet_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($realisationProjets ?? collect()) as $realisationProjet)
                                <option value="{{ $realisationProjet->id }}">
                                    {{ $realisationProjet }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.realisation_projet_id" x-text="errors.realisation_projet_id?.[0]"></div>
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
</div>
@show
