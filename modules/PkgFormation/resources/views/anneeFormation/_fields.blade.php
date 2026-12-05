{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'anneeFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'anneeFormation',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::anneeFormation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::anneeFormation.singular'),
        'bulkTitlePrefix' => __('PkgFormation::anneeFormation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'anneeFormation_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'titre' => '',
            'date_debut' => '',
            'date_fin' => '',
        ],
        'urls' => [
            'store' => route('anneeFormations.store'),
            'update' => route('anneeFormations.update', ['anneeFormation' => ':id']),
            'show' => route('anneeFormations.show', ['anneeFormation' => ':id']),
            'bulkUpdate' => route('anneeFormations.bulkUpdate'),
            'dataCalcul' => route('anneeFormations.dataCalcul'),
        ],
    ];
@endphp

@section('anneeFormation-form')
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
                            {{ ucfirst(__('PkgFormation::anneeFormation.titre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre"
                            name="titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::anneeFormation.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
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
                            {{ ucfirst(__('PkgFormation::anneeFormation.date_debut')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_debut"
                            name="date_debut"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_debut }"
                            :required="mode !== 'bulk'"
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
                            {{ ucfirst(__('PkgFormation::anneeFormation.date_fin')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_fin"
                            name="date_fin"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_fin }"
                            :required="mode !== 'bulk'"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_fin"
                            @input="markBulkField('date_fin')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></div>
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
