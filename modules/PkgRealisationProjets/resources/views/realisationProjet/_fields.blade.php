{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'realisationProjet',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'realisationProjet.realisationTaches',
                'foreignKey' => 'realisation_projet_id',
                'tab' => 'realisationTaches',
            ],
            [
                'channel' => 'realisationProjet.livrablesRealisations',
                'foreignKey' => 'realisation_projet_id',
                'tab' => 'livrablesRealisations',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationProjets::realisationProjet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationProjets::realisationProjet.singular'),
        'bulkTitlePrefix' => __('PkgRealisationProjets::realisationProjet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationProjet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => ['affectation_projet_id', 'apprenant_id'],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'affectation_projet_id' => '',
            'apprenant_id' => '',
            'etats_realisation_projet_id' => '',
            'note_cache' => '',
            'date_debut' => '',
            'date_fin' => '',
            'bareme_cache' => '',
            'progression_execution_cache' => '',
        ],
        'urls' => [
            'store' => route('realisationProjets.store'),
            'update' => route('realisationProjets.update', ['realisationProjet' => ':id']),
            'show' => route('realisationProjets.show', ['realisationProjet' => ':id']),
            'bulkUpdate' => route('realisationProjets.bulkUpdate'),
            'dataCalcul' => route('realisationProjets.dataCalcul'),
        ],
    ];
@endphp

@section('realisationProjet-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-laptop mr-1"></i> {{ __('PkgRealisationProjets::realisationProjet.singular') }}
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
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'livrablesRealisations' }"
                   @click.prevent="activeTab = 'livrablesRealisations'">
                    <i class="fas fa-file-code mr-1"></i> {{ __('PkgRealisationProjets::livrablesRealisation.plural') }}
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
                    <div class="form-group col-12 col-md-12" x-show="canEditField('affectation_projet_id')">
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('apprenant_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('apprenant_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="apprenant_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_apprenant_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_apprenant_id">
                            {{ ucfirst(__('PkgApprenants::apprenant.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_apprenant_id"
                            name="apprenant_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.apprenant_id, 'bg-light': isReadOnly('apprenant_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('apprenant_id') || isReadOnly('apprenant_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($apprenants ?? collect()) as $apprenant)
                                <option value="{{ $apprenant->id }}">
                                    {{ $apprenant }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.apprenant_id" x-text="errors.apprenant_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('etats_realisation_projet_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('etats_realisation_projet_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="etats_realisation_projet_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_etats_realisation_projet_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_etats_realisation_projet_id">
                            {{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_etats_realisation_projet_id"
                            name="etats_realisation_projet_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.etats_realisation_projet_id, 'bg-light': isReadOnly('etats_realisation_projet_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('etats_realisation_projet_id') || isReadOnly('etats_realisation_projet_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($etatsRealisationProjets ?? collect()) as $etatsRealisationProjet)
                                <option value="{{ $etatsRealisationProjet->id }}" data-color="{{ $etatsRealisationProjet->sysColor?->hex }}">
                                    {{ $etatsRealisationProjet }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.etats_realisation_projet_id" x-text="errors.etats_realisation_projet_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('note_cache')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="note_cache"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_note_cache"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_note_cache">
                            {{ ucfirst(__('PkgRealisationProjets::realisationProjet.note_cache')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_note_cache"
                            name="note_cache"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.note_cache, 'bg-light': isReadOnly('note_cache') }"
                            :readonly="isReadOnly('note_cache')"
                            :disabled="isLocked('note_cache')"
                            placeholder="{{ __('PkgRealisationProjets::realisationProjet.note_cache') }}"
                            x-model="form.note_cache"
                            @input="markBulkField('note_cache')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.note_cache" x-text="errors.note_cache?.[0]"></div>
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
                            {{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_debut')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_debut"
                            name="date_debut"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_debut, 'bg-light': isReadOnly('date_debut') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('date_debut')"
                            :disabled="isLocked('date_debut')"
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
                            {{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_fin')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_fin"
                            name="date_fin"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_fin, 'bg-light': isReadOnly('date_fin') }"
                            :readonly="isReadOnly('date_fin')"
                            :disabled="isLocked('date_fin')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_fin"
                            @input="markBulkField('date_fin')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('bareme_cache')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="bareme_cache"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_bareme_cache"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_bareme_cache">
                            {{ ucfirst(__('PkgRealisationProjets::realisationProjet.bareme_cache')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_bareme_cache"
                            name="bareme_cache"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.bareme_cache, 'bg-light': isReadOnly('bareme_cache') }"
                            :readonly="isReadOnly('bareme_cache')"
                            :disabled="isLocked('bareme_cache')"
                            placeholder="{{ __('PkgRealisationProjets::realisationProjet.bareme_cache') }}"
                            x-model="form.bareme_cache"
                            @input="markBulkField('bareme_cache')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.bareme_cache" x-text="errors.bareme_cache?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('progression_execution_cache')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="progression_execution_cache"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_progression_execution_cache"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_progression_execution_cache">
                            {{ ucfirst(__('PkgRealisationProjets::realisationProjet.progression_execution_cache')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_progression_execution_cache"
                            name="progression_execution_cache"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.progression_execution_cache, 'bg-light': isReadOnly('progression_execution_cache') }"
                            :readonly="isReadOnly('progression_execution_cache')"
                            :disabled="isLocked('progression_execution_cache')"
                            placeholder="{{ __('PkgRealisationProjets::realisationProjet.progression_execution_cache') }}"
                            x-model="form.progression_execution_cache"
                            @input="markBulkField('progression_execution_cache')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.progression_execution_cache" x-text="errors.progression_execution_cache?.[0]"></div>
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
                'channel' => 'realisationProjet.realisationTaches',
                'modalIdPrefix' => 'realisationProjet-realisationTaches',
                'includeModals' => false,
                'lockedFields' => ['realisation_projet_id'],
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
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'livrablesRealisations'" x-cloak>
            @include('PkgRealisationProjets::livrablesRealisation._index', [
                'isMany' => true,
                'channel' => 'realisationProjet.livrablesRealisations',
                'modalIdPrefix' => 'realisationProjet-livrablesRealisations',
                'includeModals' => false,
                'lockedFields' => ['realisation_projet_id'],
                'livrables' => $livrables ?? collect(),
                'realisationProjets' => $realisationProjets ?? collect(),
                'livrablesRealisationPermissions' => $livrablesRealisationPermissions ?? ($permissions ?? []),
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
            unset($this->sections['realisationProjet-form']);
        }, $__env, $__env))();
    }
@endphp
