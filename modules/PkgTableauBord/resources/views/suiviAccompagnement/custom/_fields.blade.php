@php
    $channel = $channel ?? 'suiviAccompagnement';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $typeLabels = \Modules\PkgTableauBord\Models\SuiviAccompagnement::getTypeLabels();

    $formModalConfig = [
        'entity' => 'suiviAccompagnement',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgTableauBord::suiviAccompagnement.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgTableauBord::suiviAccompagnement.singular'),
        'bulkTitlePrefix' => __('PkgTableauBord::suiviAccompagnement.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'suiviAccompagnement_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'realisation_tache_id' => '',
            'type_remediation' => \Modules\PkgTableauBord\Models\SuiviAccompagnement::TYPE_INDIVIDUELLE,
            'formateur_id' => '',
            'est_traite' => false,
            'diagnostic' => '',
            'traite_le' => '',
            'constat_accompagnement' => '',
        ],
        'urls' => [
            'store' => route('suiviAccompagnements.store'),
            'update' => route('suiviAccompagnements.update', ['suiviAccompagnement' => ':id']),
            'show' => route('suiviAccompagnements.show', ['suiviAccompagnement' => ':id']),
            'bulkUpdate' => route('suiviAccompagnements.bulkUpdate'),
            'dataCalcul' => route('suiviAccompagnements.dataCalcul'),
        ],
    ];
@endphp

@section('suiviAccompagnement-form')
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

                <h6 class="debut-groupe-title text-info">{{ __('Cible') }}</h6>
                <hr class="debut-groupe-hr">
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

                    <div class="form-group col-12 col-md-6" x-show="canEditField('formateur_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('formateur_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="formateur_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_formateur_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_formateur_id">
                            {{ ucfirst(__('PkgFormation::formateur.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk' && !isLocked('formateur_id')">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_formateur_id"
                            name="formateur_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.formateur_id, 'bg-light': isReadOnly('formateur_id') }"
                            :required="mode !== 'bulk' && !isLocked('formateur_id')"
                            :disabled="isLocked('formateur_id') || isReadOnly('formateur_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($formateurs ?? collect()) as $formateur)
                                <option value="{{ $formateur->id }}">
                                    {{ $formateur }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.formateur_id" x-text="errors.formateur_id?.[0]"></div>
                    </div>
                </div>

                <h6 class="debut-groupe-title text-info">{{ __('Accompagnement') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-4" x-show="canEditField('type_remediation')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="type_remediation"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_type_remediation"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_type_remediation">
                            {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_type_remediation"
                            name="type_remediation"
                            class="form-control"
                            :class="{ 'is-invalid': errors.type_remediation, 'bg-light': isReadOnly('type_remediation') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('type_remediation') || isReadOnly('type_remediation')"
                            x-model="form.type_remediation"
                            @change="markBulkField('type_remediation')"
                        >
                            <option value="">{{ __('Sélectionnez un type') }}</option>
                            @foreach(\Modules\PkgTableauBord\Models\SuiviAccompagnement::getTypesValides() as $typeCode)
                                <option value="{{ $typeCode }}">{{ $typeLabels[$typeCode] ?? $typeCode }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.type_remediation" x-text="errors.type_remediation?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('est_traite')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="est_traite"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_est_traite"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_est_traite">
                            {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('est_traite') }"
                                id="{{ $modalIdPrefix }}_est_traite"
                                name="est_traite"
                                :disabled="isLocked('est_traite') || isReadOnly('est_traite')"
                                x-model="form.est_traite"
                                @change="markBulkField('est_traite')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_est_traite" x-text="form.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.est_traite" x-text="errors.est_traite?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('traite_le')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="traite_le"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_traite_le"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_traite_le">
                            {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.traite_le')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_traite_le"
                            name="traite_le"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.traite_le, 'bg-light': isReadOnly('traite_le') }"
                            :readonly="isReadOnly('traite_le')"
                            :disabled="isLocked('traite_le')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.traite_le"
                            @input="markBulkField('traite_le')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.traite_le" x-text="errors.traite_le?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-6" x-show="canEditField('diagnostic')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="diagnostic"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_diagnostic"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_diagnostic">
                            {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.diagnostic')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_diagnostic"
                            name="diagnostic"
                            rows="4"
                            class="form-control"
                            :class="{ 'is-invalid': errors.diagnostic, 'bg-light': isReadOnly('diagnostic') }"
                            :readonly="isReadOnly('diagnostic')"
                            :disabled="isLocked('diagnostic')"
                            x-model="form.diagnostic"
                            @input="markBulkField('diagnostic')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.diagnostic" x-text="errors.diagnostic?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-6" x-show="canEditField('constat_accompagnement')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="constat_accompagnement"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_constat_accompagnement"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_constat_accompagnement">
                            {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.constat_accompagnement')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_constat_accompagnement"
                            name="constat_accompagnement"
                            rows="4"
                            class="form-control"
                            :class="{ 'is-invalid': errors.constat_accompagnement, 'bg-light': isReadOnly('constat_accompagnement') }"
                            :readonly="isReadOnly('constat_accompagnement')"
                            :disabled="isLocked('constat_accompagnement')"
                            x-model="form.constat_accompagnement"
                            @input="markBulkField('constat_accompagnement')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.constat_accompagnement" x-text="errors.constat_accompagnement?.[0]"></div>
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
            unset($this->sections['suiviAccompagnement-form']);
        }, $__env, $__env))();
    }
@endphp
