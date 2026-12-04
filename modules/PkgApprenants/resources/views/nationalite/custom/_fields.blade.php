@php
    $formModalConfig = [
        'entity' => 'nationalite',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprenants::nationalite.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprenants::nationalite.singular'),
        'defaultFields' => [
            'code' => '',
            'nom' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('nationalites.store'),
            'update' => route('nationalites.update', ['nationalite' => ':id']),
            'show' => route('nationalites.show', ['nationalite' => ':id']),
        ],
    ];
@endphp

<div id="nationalite-form-modal"
     class="iziModal"
     x-data='entityFormModal(@json($formModalConfig))'
     x-cloak>
    <form id="nationaliteForm"
          class="crud-form custom-form container"
          @submit.prevent="submit()"
          novalidate>
        <div class="card-body">
            <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

            <div class="row">
                <div class="form-group col-12 col-md-6">
                    <label for="nationalite_code">
                        {{ ucfirst(__('PkgApprenants::nationalite.code')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <input
                        id="nationalite_code"
                        name="code"
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': errors.code }"
                        required
                        placeholder="{{ __('PkgApprenants::nationalite.code') }}"
                        x-model="form.code"
                    >
                    <div class="invalid-feedback" x-show="errors.code" x-text="errors.code?.[0]"></div>
                </div>

                <div class="form-group col-12 col-md-6">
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
                    >
                    <div class="invalid-feedback" x-show="errors.nom" x-text="errors.nom?.[0]"></div>
                </div>

                <div class="form-group col-12 col-md-12">
                    <label for="nationalite_description">
                        {{ ucfirst(__('PkgApprenants::nationalite.description')) }}
                    </label>
                    <textarea
                        id="nationalite_description"
                        name="description"
                        rows="4"
                        class="form-control"
                        :class="{ 'is-invalid': errors.description }"
                        x-model="form.description"
                    ></textarea>
                    <div class="invalid-feedback" x-show="errors.description" x-text="errors.description?.[0]"></div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end">
            <button type="button" class="btn btn-default" @click="close()" :disabled="submitting">
                {{ __('Core::msg.cancel') }}
            </button>
            <button type="submit" class="btn btn-info ml-2" :disabled="submitting">
                <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                <span x-text="mode === 'edit' ? '{{ __('Core::msg.edit') }}' : '{{ __('Core::msg.add') }}'"></span>
            </button>
        </div>
    </form>
</div>
