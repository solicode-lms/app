{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'specialite';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'specialite',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::specialite.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::specialite.singular'),
        'bulkTitlePrefix' => __('PkgFormation::specialite.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'specialite_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'nom' => '',
            'description' => '',
            'formateurs' => [],
        ],
        'urls' => [
            'store' => route('specialites.store'),
            'update' => route('specialites.update', ['specialite' => ':id']),
            'show' => route('specialites.show', ['specialite' => ':id']),
            'bulkUpdate' => route('specialites.bulkUpdate'),
            'dataCalcul' => route('specialites.dataCalcul'),
        ],
    ];
@endphp

@section('specialite-form')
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('nom')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="nom"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_nom"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_nom">
                            {{ ucfirst(__('PkgFormation::specialite.nom')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_nom"
                            name="nom"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.nom }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::specialite.nom') }}"
                            x-model="form.nom"
                            @input="markBulkField('nom')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.nom" x-text="errors.nom?.[0]"></div>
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
                            {{ ucfirst(__('PkgFormation::specialite.description')) }}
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('formateurs')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="formateurs"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_formateurs"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_formateurs">
                            {{ ucfirst(__('PkgFormation::formateur.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_formateurs"
                            name="formateurs[]"
                            class="form-control select2"
                            multiple="multiple"
                        >
                            @foreach(($formateurs ?? collect()) as $formateur)
                                <option value="{{ $formateur->id }}">
                                    {{ $formateur }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.formateurs" x-text="errors.formateurs?.[0]"></div>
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
