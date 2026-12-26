@php
    $formModalConfig = [
        'entity' => 'nationalite',
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprenants::nationalite.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprenants::nationalite.singular'),
        'bulkTitlePrefix' => __('PkgApprenants::nationalite.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'nationalite_ids',
        'defaultFields' => [
            'code' => '',
            'nom' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('nationalites.store'),
            'update' => route('nationalites.update', ['nationalite' => ':id']),
            'show' => route('nationalites.show', ['nationalite' => ':id']),
            'bulkUpdate' => route('nationalites.bulkUpdate'),
        ],
    ];
@endphp

<div id="nationalite-form-modal" class="iziModal" data-gapp-modal="nationalite-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        <form id="nationaliteForm"
              class="crud-form custom-form"
              @submit.prevent="submit()"
              novalidate>
            <div class="px-1 pt-1 pb-2">
                <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

                <div class="alert alert-light border py-2 px-3 small mb-3" x-show="mode === 'bulk'" x-cloak>
                    <i class="fas fa-info-circle text-info mr-1"></i>
                    {{ __('Saisissez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}
                </div>

                <div class="row">
                    <div class="form-group col-12 col-md-6">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="code"
                                x-model="bulkFields"
                                id="bulk_field_code"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="nationalite_code">
                            {{ ucfirst(__('PkgApprenants::nationalite.code')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="nationalite_code"
                            name="code"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.code }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgApprenants::nationalite.code') }}"
                            x-model="form.code"
                            @input="markBulkField('code')"
                        >
                        <div class="invalid-feedback" x-show="errors.code" x-text="errors.code?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-6">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="nom"
                                x-model="bulkFields"
                                id="bulk_field_nom"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="nationalite_nom">
                            {{ ucfirst(__('PkgApprenants::nationalite.nom')) }}
                        </label>
                        <input
                            id="nationalite_nom"
                            name="nom"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.nom }"
                            placeholder="{{ __('PkgApprenants::nationalite.nom') }}"
                            x-model="form.nom"
                            @input="markBulkField('nom')"
                        >
                        <div class="invalid-feedback" x-show="errors.nom" x-text="errors.nom?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-12">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="description"
                                x-model="bulkFields"
                                id="bulk_field_description"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="nationalite_description">
                            {{ ucfirst(__('PkgApprenants::nationalite.description')) }}
                        </label>
                        <textarea
                            id="nationalite_description"
                            name="description"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.description }"
                            x-model="form.description"
                            @input="markBulkField('description')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.description" x-text="errors.description?.[0]"></div>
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
