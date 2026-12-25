{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'realisationTache.historiqueRealisationTaches',
                'foreignKey' => 'realisation_tache_id',
                'tab' => 'historiqueRealisationTaches',
            ],
            [
                'channel' => 'realisationTache.liveCodings',
                'foreignKey' => 'realisation_tache_id',
                'tab' => 'liveCodings',
            ],
            [
                'channel' => 'realisationTache.presenceTacheAbsences',
                'foreignKey' => 'realisation_tache_id',
                'tab' => 'presenceTacheAbsences',
            ],
            [
                'channel' => 'realisationTache.revisionTaches',
                'foreignKey' => 'realisation_tache_id',
                'tab' => 'revisionTaches',
            ],
            [
                'channel' => 'realisationTache.suiviAccompagnements',
                'foreignKey' => 'realisation_tache_id',
                'tab' => 'suiviAccompagnements',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::realisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::realisationTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::realisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => ['tache_id'],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'tache_id' => '',
            'etat_realisation_tache_id' => '',
            'remarque_evaluateur' => '',
            'note' => '',
            'is_live_coding' => false,
            'remarques_formateur' => '',
            'remarques_apprenant' => '',
        ],
        'urls' => [
            'store' => route('realisationTaches.store'),
            'update' => route('realisationTaches.update', ['realisationTache' => ':id']),
            'show' => route('realisationTaches.show', ['realisationTache' => ':id']),
            'bulkUpdate' => route('realisationTaches.bulkUpdate'),
            'dataCalcul' => route('realisationTaches.dataCalcul'),
        ],
    ];
@endphp

@section('realisationTache-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-laptop-code mr-1"></i> {{ __('PkgRealisationTache::realisationTache.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'historiqueRealisationTaches' }"
                   @click.prevent="activeTab = 'historiqueRealisationTaches'">
                    <i class="fas fa-history mr-1"></i> {{ __('PkgRealisationTache::historiqueRealisationTache.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'liveCodings' }"
                   @click.prevent="activeTab = 'liveCodings'">
                    <i class="fas fa-table mr-1"></i> {{ __('PkgRealisationTache::liveCoding.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'presenceTacheAbsences' }"
                   @click.prevent="activeTab = 'presenceTacheAbsences'">
                    <i class="fas fa-table mr-1"></i> {{ __('PkgAbsences::presenceTacheAbsence.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'revisionTaches' }"
                   @click.prevent="activeTab = 'revisionTaches'">
                    <i class="fas fa-table mr-1"></i> {{ __('PkgRealisationTache::revisionTache.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'suiviAccompagnements' }"
                   @click.prevent="activeTab = 'suiviAccompagnements'">
                    <i class="fas fa-table mr-1"></i> {{ __('PkgTableauBord::suiviAccompagnement.plural') }}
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

                <h6 class="debut-groupe-title text-info">{{ __('Informations générales') }}</h6>
                <hr class="debut-groupe-hr">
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




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('État') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('etat_realisation_tache_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('etat_realisation_tache_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="etat_realisation_tache_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_tache_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_etat_realisation_tache_id">
                            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_etat_realisation_tache_id"
                            name="etat_realisation_tache_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.etat_realisation_tache_id, 'bg-light': isReadOnly('etat_realisation_tache_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('etat_realisation_tache_id') || isReadOnly('etat_realisation_tache_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($etatRealisationTaches ?? collect()) as $etatRealisationTache)
                                <option value="{{ $etatRealisationTache->id }}" data-color="{{ $etatRealisationTache->sysColor?->hex }}">
                                    {{ $etatRealisationTache }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.etat_realisation_tache_id" x-text="errors.etat_realisation_tache_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('note')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="note"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_note"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_note">
                            {{ ucfirst(__('PkgRealisationTache::realisationTache.note')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_note"
                            name="note"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.note, 'bg-light': isReadOnly('note') }"
                            :readonly="isReadOnly('note')"
                            :disabled="isLocked('note')"
                            placeholder="{{ __('PkgRealisationTache::realisationTache.note') }}"
                            x-model="form.note"
                            @input="markBulkField('note')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.note" x-text="errors.note?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_live_coding')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_live_coding"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_live_coding"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_live_coding">
                            {{ ucfirst(__('PkgRealisationTache::realisationTache.is_live_coding')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_live_coding') }"
                                id="{{ $modalIdPrefix }}_is_live_coding"
                                name="is_live_coding"
                                :disabled="isLocked('is_live_coding') || isReadOnly('is_live_coding')"
                                x-model="form.is_live_coding"
                                @change="markBulkField('is_live_coding')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_live_coding" x-text="form.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_live_coding" x-text="errors.is_live_coding?.[0]"></div>
                    </div>




                </div>
                <h6 class="debut-groupe-title text-info">{{ __('Remarques') }}</h6>
                <hr class="debut-groupe-hr">
                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('remarques_formateur')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="remarques_formateur"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_remarques_formateur"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_remarques_formateur">
                            {{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_formateur')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_remarques_formateur"
                            name="remarques_formateur"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.remarques_formateur, 'bg-light': isReadOnly('remarques_formateur') }"
                            :readonly="isReadOnly('remarques_formateur')"
                            :disabled="isLocked('remarques_formateur')"
                            x-model="form.remarques_formateur"
                            @input="markBulkField('remarques_formateur')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.remarques_formateur" x-text="errors.remarques_formateur?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('remarques_apprenant')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="remarques_apprenant"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_remarques_apprenant"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_remarques_apprenant">
                            {{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_apprenant')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_remarques_apprenant"
                            name="remarques_apprenant"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.remarques_apprenant, 'bg-light': isReadOnly('remarques_apprenant') }"
                            :readonly="isReadOnly('remarques_apprenant')"
                            :disabled="isLocked('remarques_apprenant')"
                            x-model="form.remarques_apprenant"
                            @input="markBulkField('remarques_apprenant')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.remarques_apprenant" x-text="errors.remarques_apprenant?.[0]"></div>
                    </div>




                </div>
                <div class="row">
                    <div class="form-group col-12 col-md-12" x-show="canEditField('remarque_evaluateur')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="remarque_evaluateur"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_remarque_evaluateur"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_remarque_evaluateur">
                            {{ ucfirst(__('PkgRealisationTache::realisationTache.remarque_evaluateur')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_remarque_evaluateur"
                            name="remarque_evaluateur"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.remarque_evaluateur, 'bg-light': isReadOnly('remarque_evaluateur') }"
                            :readonly="isReadOnly('remarque_evaluateur')"
                            :disabled="isLocked('remarque_evaluateur')"
                            x-model="form.remarque_evaluateur"
                            @input="markBulkField('remarque_evaluateur')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.remarque_evaluateur" x-text="errors.remarque_evaluateur?.[0]"></div>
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
        <div x-show="mode === 'edit' && activeTab === 'historiqueRealisationTaches'" x-cloak>
            @include('PkgRealisationTache::historiqueRealisationTache._index', [
                'isMany' => true,
                'channel' => 'realisationTache.historiqueRealisationTaches',
                'modalIdPrefix' => 'realisationTache-historiqueRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'users' => $users ?? collect(),
                'historiqueRealisationTachePermissions' => $historiqueRealisationTachePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'liveCodings'" x-cloak>
            @include('PkgRealisationTache::liveCoding._index', [
                'isMany' => true,
                'channel' => 'realisationTache.liveCodings',
                'modalIdPrefix' => 'realisationTache-liveCodings',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'liveCodingPermissions' => $liveCodingPermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'presenceTacheAbsences'" x-cloak>
            @include('PkgAbsences::presenceTacheAbsence._index', [
                'isMany' => true,
                'channel' => 'realisationTache.presenceTacheAbsences',
                'modalIdPrefix' => 'realisationTache-presenceTacheAbsences',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'presences' => $presences ?? collect(),
                'realisationTaches' => $realisationTaches ?? collect(),
                'ancienEtatRealisationTaches' => $ancienEtatRealisationTaches ?? collect(),
                'presenceTacheAbsencePermissions' => $presenceTacheAbsencePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'revisionTaches'" x-cloak>
            @include('PkgRealisationTache::revisionTache._index', [
                'isMany' => true,
                'channel' => 'realisationTache.revisionTaches',
                'modalIdPrefix' => 'realisationTache-revisionTaches',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'revisionTachePermissions' => $revisionTachePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'suiviAccompagnements'" x-cloak>
            @include('PkgTableauBord::suiviAccompagnement._index', [
                'isMany' => true,
                'channel' => 'realisationTache.suiviAccompagnements',
                'modalIdPrefix' => 'realisationTache-suiviAccompagnements',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'suiviAccompagnementPermissions' => $suiviAccompagnementPermissions ?? ($permissions ?? []),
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
            unset($this->sections['realisationTache-form']);
        }, $__env, $__env))();
    }
@endphp
