{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'anneeFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'anneeFormation',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'anneeFormation.affectationProjets',
                'foreignKey' => 'annee_formation_id',
                'tab' => 'affectationProjets',
            ],
            [
                'channel' => 'anneeFormation.sessionFormations',
                'foreignKey' => 'annee_formation_id',
                'tab' => 'sessionFormations',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::anneeFormation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::anneeFormation.singular'),
        'bulkTitlePrefix' => __('PkgFormation::anneeFormation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'anneeFormation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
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
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-calendar-plus mr-1"></i> {{ __('PkgFormation::anneeFormation.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'affectationProjets' }"
                   @click.prevent="activeTab = 'affectationProjets'">
                    <i class="fas fa-calendar-check mr-1"></i> {{ __('PkgRealisationProjets::affectationProjet.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'sessionFormations' }"
                   @click.prevent="activeTab = 'sessionFormations'">
                    <i class="fas fa-map mr-1"></i> {{ __('PkgSessions::sessionFormation.plural') }}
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
                            :class="{ 'is-invalid': errors.titre, 'bg-light': isReadOnly('titre') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('titre')"
                            :disabled="isLocked('titre')"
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
                            {{ ucfirst(__('PkgFormation::anneeFormation.date_fin')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_fin"
                            name="date_fin"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_fin, 'bg-light': isReadOnly('date_fin') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('date_fin')"
                            :disabled="isLocked('date_fin')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_fin"
                            @input="markBulkField('date_fin')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></div>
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
        <div x-show="mode === 'edit' && activeTab === 'affectationProjets'" x-cloak>
            @include('PkgRealisationProjets::affectationProjet._index', [
                'isMany' => true,
                'channel' => 'anneeFormation.affectationProjets',
                'modalIdPrefix' => 'anneeFormation-affectationProjets',
                'includeModals' => false,
                'lockedFields' => ['annee_formation_id'],
                'projets' => $projets ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'evaluateurs' => $evaluateurs ?? collect(),
                'affectationProjetPermissions' => $affectationProjetPermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'sessionFormations'" x-cloak>
            @include('PkgSessions::sessionFormation._index', [
                'isMany' => true,
                'channel' => 'anneeFormation.sessionFormations',
                'modalIdPrefix' => 'anneeFormation-sessionFormations',
                'includeModals' => false,
                'lockedFields' => ['annee_formation_id'],
                'filieres' => $filieres ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'sessionFormationPermissions' => $sessionFormationPermissions ?? ($permissions ?? []),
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
            unset($this->sections['anneeFormation-form']);
        }, $__env, $__env))();
    }
@endphp
