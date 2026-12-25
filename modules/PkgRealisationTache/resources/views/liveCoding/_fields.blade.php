{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'liveCoding';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'liveCoding',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::liveCoding.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::liveCoding.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::liveCoding.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'liveCoding_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'realisation_tache_id' => '',
            'tentative' => '',
            'est_valide' => false,
            'date_passage' => '',
            'commentaire' => '',
        ],
        'urls' => [
            'store' => route('liveCodings.store'),
            'update' => route('liveCodings.update', ['liveCoding' => ':id']),
            'show' => route('liveCodings.show', ['liveCoding' => ':id']),
            'bulkUpdate' => route('liveCodings.bulkUpdate'),
            'dataCalcul' => route('liveCodings.dataCalcul'),
        ],
    ];
@endphp

@section('liveCoding-form')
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('realisation_tache_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('realisation_tache_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="realisation_tache_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_realisation_tache_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_realisation_tache_id">
                            {{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_realisation_tache_id"
                            name="realisation_tache_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.realisation_tache_id, 'bg-light': isReadOnly('realisation_tache_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('realisation_tache_id') || isReadOnly('realisation_tache_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($realisationTaches ?? collect()) as $realisationTache)
                                <option value="{{ $realisationTache->id }}">
                                    {{ $realisationTache }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.realisation_tache_id" x-text="errors.realisation_tache_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('tentative')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="tentative"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_tentative"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_tentative">
                            {{ ucfirst(__('PkgRealisationTache::liveCoding.tentative')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_tentative"
                            name="tentative"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.tentative, 'bg-light': isReadOnly('tentative') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('tentative')"
                            :disabled="isLocked('tentative')"
                            placeholder="{{ __('PkgRealisationTache::liveCoding.tentative') }}"
                            x-model="form.tentative"
                            @input="markBulkField('tentative')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.tentative" x-text="errors.tentative?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('est_valide')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="est_valide"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_est_valide"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_est_valide">
                            {{ ucfirst(__('PkgRealisationTache::liveCoding.est_valide')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('est_valide') }"
                                id="{{ $modalIdPrefix }}_est_valide"
                                name="est_valide"
                                :disabled="isLocked('est_valide') || isReadOnly('est_valide')"
                                x-model="form.est_valide"
                                @change="markBulkField('est_valide')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_est_valide" x-text="form.est_valide ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.est_valide" x-text="errors.est_valide?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('date_passage')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="date_passage"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_date_passage"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_date_passage">
                            {{ ucfirst(__('PkgRealisationTache::liveCoding.date_passage')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_passage"
                            name="date_passage"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_passage, 'bg-light': isReadOnly('date_passage') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('date_passage')"
                            :disabled="isLocked('date_passage')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_passage"
                            @input="markBulkField('date_passage')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_passage" x-text="errors.date_passage?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('commentaire')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="commentaire"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_commentaire"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_commentaire">
                            {{ ucfirst(__('PkgRealisationTache::liveCoding.commentaire')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_commentaire"
                            name="commentaire"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.commentaire, 'bg-light': isReadOnly('commentaire') }"
                            :readonly="isReadOnly('commentaire')"
                            :disabled="isLocked('commentaire')"
                            x-model="form.commentaire"
                            @input="markBulkField('commentaire')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.commentaire" x-text="errors.commentaire?.[0]"></div>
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
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['liveCoding-form']);
        }, $__env, $__env))();
    }
@endphp
