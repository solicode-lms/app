{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'historiqueRealisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'historiqueRealisationTache',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::historiqueRealisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::historiqueRealisationTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::historiqueRealisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'historiqueRealisationTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'changement' => '',
            'dateModification' => '',
            'realisation_tache_id' => '',
            'user_id' => '',
            'isFeedback' => false,
        ],
        'urls' => [
            'store' => route('historiqueRealisationTaches.store'),
            'update' => route('historiqueRealisationTaches.update', ['historiqueRealisationTache' => ':id']),
            'show' => route('historiqueRealisationTaches.show', ['historiqueRealisationTache' => ':id']),
            'bulkUpdate' => route('historiqueRealisationTaches.bulkUpdate'),
            'dataCalcul' => route('historiqueRealisationTaches.dataCalcul'),
        ],
    ];
@endphp

@section('historiqueRealisationTache-form')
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
                    <div class="form-group col-12 col-md-12" x-show="canEditField('changement')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="changement"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_changement"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_changement">
                            {{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.changement')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_changement"
                            name="changement"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.changement, 'bg-light': isReadOnly('changement') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('changement')"
                            :disabled="isLocked('changement')"
                            x-model="form.changement"
                            @input="markBulkField('changement')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.changement" x-text="errors.changement?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('dateModification')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="dateModification"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_dateModification"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_dateModification">
                            {{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.dateModification')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_dateModification"
                            name="dateModification"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.dateModification, 'bg-light': isReadOnly('dateModification') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('dateModification')"
                            :disabled="isLocked('dateModification')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.dateModification"
                            @input="markBulkField('dateModification')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.dateModification" x-text="errors.dateModification?.[0]"></div>
                    </div>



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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('user_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('user_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="user_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_user_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_user_id">
                            {{ ucfirst(__('PkgAutorisation::user.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_user_id"
                            name="user_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.user_id, 'bg-light': isReadOnly('user_id') }"
                            :disabled="isLocked('user_id') || isReadOnly('user_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($users ?? collect()) as $user)
                                <option value="{{ $user->id }}">
                                    {{ $user }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.user_id" x-text="errors.user_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('isFeedback')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="isFeedback"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_isFeedback"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_isFeedback">
                            {{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.isFeedback')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('isFeedback') }"
                                id="{{ $modalIdPrefix }}_isFeedback"
                                name="isFeedback"
                                :disabled="isLocked('isFeedback') || isReadOnly('isFeedback')"
                                x-model="form.isFeedback"
                                @change="markBulkField('isFeedback')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_isFeedback" x-text="form.isFeedback ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.isFeedback" x-text="errors.isFeedback?.[0]"></div>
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
            unset($this->sections['historiqueRealisationTache-form']);
        }, $__env, $__env))();
    }
@endphp
