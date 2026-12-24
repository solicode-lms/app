{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'mobilisationUa';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'mobilisationUa',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'mobilisationUa.taches',
                'foreignKey' => 'mobilisation_ua_id',
                'tab' => 'taches',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCreationProjet::mobilisationUa.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCreationProjet::mobilisationUa.singular'),
        'bulkTitlePrefix' => __('PkgCreationProjet::mobilisationUa.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'mobilisationUa_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => ['unite_apprentissage_id'],
        'readOnlyFields' => ['bareme_evaluation_prototype', 'bareme_evaluation_projet'],
        'computedFields' => [
            'unite_apprentissage_id' => ['targets' => ['bareme_evaluation_prototype', 'bareme_evaluation_projet', 'criteres_evaluation_prototype', 'criteres_evaluation_projet']],
        ],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'unite_apprentissage_id' => '',
            'bareme_evaluation_prototype' => '',
            'bareme_evaluation_projet' => '',
            'criteres_evaluation_prototype' => '',
            'criteres_evaluation_projet' => '',
            'projet_id' => '',
        ],
        'urls' => [
            'store' => route('mobilisationUas.store'),
            'update' => route('mobilisationUas.update', ['mobilisationUa' => ':id']),
            'show' => route('mobilisationUas.show', ['mobilisationUa' => ':id']),
            'bulkUpdate' => route('mobilisationUas.bulkUpdate'),
            'dataCalcul' => route('mobilisationUas.dataCalcul'),
        ],
    ];
@endphp

@section('mobilisationUa-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas  fa-seedling mr-1"></i> {{ __('PkgCreationProjet::mobilisationUa.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'taches' }"
                   @click.prevent="activeTab = 'taches'">
                    <i class="fas fa-tasks mr-1"></i> {{ __('PkgCreationTache::tache.plural') }}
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
                    <div class="form-group col-12 col-md-12" x-show="canEditField('unite_apprentissage_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('unite_apprentissage_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="unite_apprentissage_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_unite_apprentissage_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_unite_apprentissage_id">
                            {{ ucfirst(__('PkgCompetences::uniteApprentissage.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_unite_apprentissage_id"
                            name="unite_apprentissage_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.unite_apprentissage_id, 'bg-light': isReadOnly('unite_apprentissage_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('unite_apprentissage_id') || isReadOnly('unite_apprentissage_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($uniteApprentissages ?? collect()) as $uniteApprentissage)
                                <option value="{{ $uniteApprentissage->id }}">
                                    {{ $uniteApprentissage }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.unite_apprentissage_id" x-text="errors.unite_apprentissage_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('bareme_evaluation_prototype')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="bareme_evaluation_prototype"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_bareme_evaluation_prototype"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_bareme_evaluation_prototype">
                            {{ ucfirst(__('PkgCreationProjet::mobilisationUa.bareme_evaluation_prototype')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_bareme_evaluation_prototype"
                            name="bareme_evaluation_prototype"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.bareme_evaluation_prototype, 'bg-light': isReadOnly('bareme_evaluation_prototype') }"
                            :readonly="isReadOnly('bareme_evaluation_prototype')"
                            :disabled="isLocked('bareme_evaluation_prototype')"
                            placeholder="{{ __('PkgCreationProjet::mobilisationUa.bareme_evaluation_prototype') }}"
                            x-model="form.bareme_evaluation_prototype"
                            @input="markBulkField('bareme_evaluation_prototype')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.bareme_evaluation_prototype" x-text="errors.bareme_evaluation_prototype?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('bareme_evaluation_projet')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="bareme_evaluation_projet"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_bareme_evaluation_projet"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_bareme_evaluation_projet">
                            {{ ucfirst(__('PkgCreationProjet::mobilisationUa.bareme_evaluation_projet')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_bareme_evaluation_projet"
                            name="bareme_evaluation_projet"
                            type="number"
                            step="0.01"
                            class="form-control"
                            :class="{ 'is-invalid': errors.bareme_evaluation_projet, 'bg-light': isReadOnly('bareme_evaluation_projet') }"
                            :readonly="isReadOnly('bareme_evaluation_projet')"
                            :disabled="isLocked('bareme_evaluation_projet')"
                            placeholder="{{ __('PkgCreationProjet::mobilisationUa.bareme_evaluation_projet') }}"
                            x-model="form.bareme_evaluation_projet"
                            @input="markBulkField('bareme_evaluation_projet')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.bareme_evaluation_projet" x-text="errors.bareme_evaluation_projet?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('criteres_evaluation_prototype')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="criteres_evaluation_prototype"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_criteres_evaluation_prototype"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_criteres_evaluation_prototype">
                            {{ ucfirst(__('PkgCreationProjet::mobilisationUa.criteres_evaluation_prototype')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_criteres_evaluation_prototype"
                            name="criteres_evaluation_prototype"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.criteres_evaluation_prototype, 'bg-light': isReadOnly('criteres_evaluation_prototype') }"
                            :readonly="isReadOnly('criteres_evaluation_prototype')"
                            :disabled="isLocked('criteres_evaluation_prototype')"
                            x-model="form.criteres_evaluation_prototype"
                            @input="markBulkField('criteres_evaluation_prototype')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.criteres_evaluation_prototype" x-text="errors.criteres_evaluation_prototype?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('criteres_evaluation_projet')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="criteres_evaluation_projet"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_criteres_evaluation_projet"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_criteres_evaluation_projet">
                            {{ ucfirst(__('PkgCreationProjet::mobilisationUa.criteres_evaluation_projet')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_criteres_evaluation_projet"
                            name="criteres_evaluation_projet"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.criteres_evaluation_projet, 'bg-light': isReadOnly('criteres_evaluation_projet') }"
                            :readonly="isReadOnly('criteres_evaluation_projet')"
                            :disabled="isLocked('criteres_evaluation_projet')"
                            x-model="form.criteres_evaluation_projet"
                            @input="markBulkField('criteres_evaluation_projet')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.criteres_evaluation_projet" x-text="errors.criteres_evaluation_projet?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('projet_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('projet_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="projet_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_projet_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_projet_id">
                            {{ ucfirst(__('PkgCreationProjet::projet.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_projet_id"
                            name="projet_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.projet_id, 'bg-light': isReadOnly('projet_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('projet_id') || isReadOnly('projet_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($projets ?? collect()) as $projet)
                                <option value="{{ $projet->id }}">
                                    {{ $projet }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.projet_id" x-text="errors.projet_id?.[0]"></div>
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
        <div x-show="mode === 'edit' && activeTab === 'taches'" x-cloak>
            @include('PkgCreationTache::tache._index', [
                'isMany' => true,
                'channel' => 'mobilisationUa.taches',
                'modalIdPrefix' => 'mobilisationUa-taches',
                'includeModals' => false,
                'lockedFields' => ['mobilisation_ua_id'],
                'projets' => $projets ?? collect(),
                'equipeProjets' => $equipeProjets ?? collect(),
                'phaseProjets' => $phaseProjets ?? collect(),
                'phaseEvaluations' => $phaseEvaluations ?? collect(),
                'chapitres' => $chapitres ?? collect(),
                'mobilisationUas' => $mobilisationUas ?? collect(),
                'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
                'livrables' => $livrables ?? collect(),
                'tachePermissions' => $tachePermissions ?? ($permissions ?? []),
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
