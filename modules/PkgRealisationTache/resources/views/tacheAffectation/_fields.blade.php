{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'tacheAffectation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'tacheAffectation',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'tacheAffectation.realisationTaches',
                'foreignKey' => 'tache_affectation_id',
                'tab' => 'realisationTaches',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::tacheAffectation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::tacheAffectation.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::tacheAffectation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'tacheAffectation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'tache_id' => '',
            'affectation_projet_id' => '',
            'pourcentage_realisation_cache' => '',
            'seuil_live_coding' => '',
            'apprenant_live_coding_cache' => '',
            'date_fin_live_coding_collectif' => '',
        ],
        'urls' => [
            'store' => route('tacheAffectations.store'),
            'update' => route('tacheAffectations.update', ['tacheAffectation' => ':id']),
            'show' => route('tacheAffectations.show', ['tacheAffectation' => ':id']),
            'bulkUpdate' => route('tacheAffectations.bulkUpdate'),
            'dataCalcul' => route('tacheAffectations.dataCalcul'),
        ],
    ];
@endphp

@section('tacheAffectation-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-table mr-1"></i> {{ __('PkgRealisationTache::tacheAffectation.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'realisationTaches' }"
                   @click.prevent="activeTab = 'realisationTaches'">
                    <i class="fas fa-laptop-code mr-1"></i> {{ __('PkgRealisationTache::realisationTache.plural') }}
                </a>
            </li>
        </ul>

        <div x-show="activeTab === 'main'">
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('tache_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('tache_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="tache_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_tache_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_tache_id">
                            {{ ucfirst(__('PkgCreationTache::tache.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_tache_id"
                            name="tache_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.tache_id, 'bg-light': isReadOnly('tache_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('tache_id') || isReadOnly('tache_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($taches ?? collect()) as $tache)
                                <option value="{{ $tache->id }}">
                                    {{ $tache }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.tache_id" x-text="errors.tache_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('affectation_projet_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('affectation_projet_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="affectation_projet_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_affectation_projet_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_affectation_projet_id">
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_affectation_projet_id"
                            name="affectation_projet_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.affectation_projet_id, 'bg-light': isReadOnly('affectation_projet_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('affectation_projet_id') || isReadOnly('affectation_projet_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($affectationProjets ?? collect()) as $affectationProjet)
                                <option value="{{ $affectationProjet->id }}">
                                    {{ $affectationProjet }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.affectation_projet_id" x-text="errors.affectation_projet_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('pourcentage_realisation_cache')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="pourcentage_realisation_cache"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_pourcentage_realisation_cache"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_pourcentage_realisation_cache">
                            {{ ucfirst(__('PkgRealisationTache::tacheAffectation.pourcentage_realisation_cache')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_pourcentage_realisation_cache"
                            name="pourcentage_realisation_cache"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.pourcentage_realisation_cache, 'bg-light': isReadOnly('pourcentage_realisation_cache') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('pourcentage_realisation_cache')"
                            :disabled="isLocked('pourcentage_realisation_cache')"
                            placeholder="{{ __('PkgRealisationTache::tacheAffectation.pourcentage_realisation_cache') }}"
                            x-model="form.pourcentage_realisation_cache"
                            @input="markBulkField('pourcentage_realisation_cache')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.pourcentage_realisation_cache" x-text="errors.pourcentage_realisation_cache?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('seuil_live_coding')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="seuil_live_coding"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_seuil_live_coding"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_seuil_live_coding">
                            {{ ucfirst(__('PkgRealisationTache::tacheAffectation.seuil_live_coding')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_seuil_live_coding"
                            name="seuil_live_coding"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.seuil_live_coding, 'bg-light': isReadOnly('seuil_live_coding') }"
                            :readonly="isReadOnly('seuil_live_coding')"
                            :disabled="isLocked('seuil_live_coding')"
                            placeholder="{{ __('PkgRealisationTache::tacheAffectation.seuil_live_coding') }}"
                            x-model="form.seuil_live_coding"
                            @input="markBulkField('seuil_live_coding')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.seuil_live_coding" x-text="errors.seuil_live_coding?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('apprenant_live_coding_cache')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="apprenant_live_coding_cache"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_apprenant_live_coding_cache"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_apprenant_live_coding_cache">
                            {{ ucfirst(__('PkgRealisationTache::tacheAffectation.apprenant_live_coding_cache')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_apprenant_live_coding_cache"
                            name="apprenant_live_coding_cache"
                            rows="4"
                            class="form-control font-monospace"
                            :class="{ 'is-invalid': errors.apprenant_live_coding_cache }"
                            x-model="form.apprenant_live_coding_cache"
                            @input="markBulkField('apprenant_live_coding_cache')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.apprenant_live_coding_cache" x-text="errors.apprenant_live_coding_cache?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('date_fin_live_coding_collectif')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="date_fin_live_coding_collectif"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_date_fin_live_coding_collectif"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_date_fin_live_coding_collectif">
                            {{ ucfirst(__('PkgRealisationTache::tacheAffectation.date_fin_live_coding_collectif')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_fin_live_coding_collectif"
                            name="date_fin_live_coding_collectif"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_fin_live_coding_collectif, 'bg-light': isReadOnly('date_fin_live_coding_collectif') }"
                            :readonly="isReadOnly('date_fin_live_coding_collectif')"
                            :disabled="isLocked('date_fin_live_coding_collectif')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_fin_live_coding_collectif"
                            @input="markBulkField('date_fin_live_coding_collectif')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_fin_live_coding_collectif" x-text="errors.date_fin_live_coding_collectif?.[0]"></div>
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

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationTaches'" x-cloak>
            @include('PkgRealisationTache::realisationTache._index', [
                'isMany' => true,
                'channel' => 'tacheAffectation.realisationTaches',
                'modalIdPrefix' => 'tacheAffectation-realisationTaches',
                'includeModals' => false,
                'lockedFields' => ['tache_affectation_id'],
                'taches' => $taches ?? collect(),
                'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
                'realisationProjets' => $realisationProjets ?? collect(),
                'tacheAffectations' => $tacheAffectations ?? collect(),
                'realisationTachePermissions' => $realisationTachePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['tacheAffectation-form']);
        }, $__env, $__env))();
    }
@endphp
