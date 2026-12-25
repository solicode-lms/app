{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'presenceTacheAbsence';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'presenceTacheAbsence',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAbsences::presenceTacheAbsence.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAbsences::presenceTacheAbsence.singular'),
        'bulkTitlePrefix' => __('PkgAbsences::presenceTacheAbsence.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'presenceTacheAbsence_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'presence_id' => '',
            'realisation_tache_id' => '',
            'ancien_etat_realisation_tache_id' => '',
        ],
        'urls' => [
            'store' => route('presenceTacheAbsences.store'),
            'update' => route('presenceTacheAbsences.update', ['presenceTacheAbsence' => ':id']),
            'show' => route('presenceTacheAbsences.show', ['presenceTacheAbsence' => ':id']),
            'bulkUpdate' => route('presenceTacheAbsences.bulkUpdate'),
            'dataCalcul' => route('presenceTacheAbsences.dataCalcul'),
        ],
    ];
@endphp

@section('presenceTacheAbsence-form')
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('presence_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('presence_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="presence_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_presence_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_presence_id">
                            {{ ucfirst(__('PkgAbsences::presence.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_presence_id"
                            name="presence_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.presence_id, 'bg-light': isReadOnly('presence_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('presence_id') || isReadOnly('presence_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($presences ?? collect()) as $presence)
                                <option value="{{ $presence->id }}">
                                    {{ $presence }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.presence_id" x-text="errors.presence_id?.[0]"></div>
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('ancien_etat_realisation_tache_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('ancien_etat_realisation_tache_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="ancien_etat_realisation_tache_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_ancien_etat_realisation_tache_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_ancien_etat_realisation_tache_id">
                            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_ancien_etat_realisation_tache_id"
                            name="ancien_etat_realisation_tache_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.ancien_etat_realisation_tache_id, 'bg-light': isReadOnly('ancien_etat_realisation_tache_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('ancien_etat_realisation_tache_id') || isReadOnly('ancien_etat_realisation_tache_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($ancienEtatRealisationTaches ?? collect()) as $etatRealisationTache)
                                <option value="{{ $etatRealisationTache->id }}" data-color="{{ $etatRealisationTache->sysColor?->hex }}">
                                    {{ $etatRealisationTache }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.ancien_etat_realisation_tache_id" x-text="errors.ancien_etat_realisation_tache_id?.[0]"></div>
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
            unset($this->sections['presenceTacheAbsence-form']);
        }, $__env, $__env))();
    }
@endphp
