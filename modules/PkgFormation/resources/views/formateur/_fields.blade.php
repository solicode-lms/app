{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'formateur';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'formateur',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'formateur.etatRealisationTaches',
                'foreignKey' => 'formateur_id',
                'tab' => 'etatRealisationTaches',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::formateur.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::formateur.singular'),
        'bulkTitlePrefix' => __('PkgFormation::formateur.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'formateur_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'matricule' => '',
            'nom' => '',
            'prenom' => '',
            'specialites' => [],
            'groupes' => [],
            'email' => '',
            'tele_num' => '',
            'user_id' => '',
        ],
        'urls' => [
            'store' => route('formateurs.store'),
            'update' => route('formateurs.update', ['formateur' => ':id']),
            'show' => route('formateurs.show', ['formateur' => ':id']),
            'bulkUpdate' => route('formateurs.bulkUpdate'),
            'dataCalcul' => route('formateurs.dataCalcul'),
        ],
    ];
@endphp

@section('formateur-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-user-tie mr-1"></i> {{ __('PkgFormation::formateur.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'etatRealisationTaches' }"
                   @click.prevent="activeTab = 'etatRealisationTaches'">
                    <i class="fas fa-check mr-1"></i> {{ __('PkgRealisationTache::etatRealisationTache.plural') }}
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('matricule')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="matricule"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_matricule"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_matricule">
                            {{ ucfirst(__('PkgFormation::formateur.matricule')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_matricule"
                            name="matricule"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.matricule }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::formateur.matricule') }}"
                            x-model="form.matricule"
                            @input="markBulkField('matricule')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.matricule" x-text="errors.matricule?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('nom')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="nom"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_nom"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_nom">
                            {{ ucfirst(__('PkgFormation::formateur.nom')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_nom"
                            name="nom"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.nom }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::formateur.nom') }}"
                            x-model="form.nom"
                            @input="markBulkField('nom')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.nom" x-text="errors.nom?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('prenom')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="prenom"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_prenom"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_prenom">
                            {{ ucfirst(__('PkgFormation::formateur.prenom')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_prenom"
                            name="prenom"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.prenom }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::formateur.prenom') }}"
                            x-model="form.prenom"
                            @input="markBulkField('prenom')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.prenom" x-text="errors.prenom?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('specialites')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="specialites"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_specialites"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_specialites">
                            {{ ucfirst(__('PkgFormation::specialite.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_specialites"
                            name="specialites[]"
                            class="form-control select2"
                            multiple="multiple"
                        >
                            @foreach(($specialites ?? collect()) as $specialite)
                                <option value="{{ $specialite->id }}">
                                    {{ $specialite }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.specialites" x-text="errors.specialites?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('groupes')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="groupes"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_groupes"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_groupes">
                            {{ ucfirst(__('PkgApprenants::groupe.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_groupes"
                            name="groupes[]"
                            class="form-control select2"
                            multiple="multiple"
                        >
                            @foreach(($groupes ?? collect()) as $groupe)
                                <option value="{{ $groupe->id }}">
                                    {{ $groupe }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.groupes" x-text="errors.groupes?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('email')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="email"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_email"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_email">
                            {{ ucfirst(__('PkgFormation::formateur.email')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_email"
                            name="email"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.email }"
                            placeholder="{{ __('PkgFormation::formateur.email') }}"
                            x-model="form.email"
                            @input="markBulkField('email')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.email" x-text="errors.email?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('tele_num')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="tele_num"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_tele_num"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_tele_num">
                            {{ ucfirst(__('PkgFormation::formateur.tele_num')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_tele_num"
                            name="tele_num"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.tele_num }"
                            placeholder="{{ __('PkgFormation::formateur.tele_num') }}"
                            x-model="form.tele_num"
                            @input="markBulkField('tele_num')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.tele_num" x-text="errors.tele_num?.[0]"></div>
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
                            :class="{ 'is-invalid': errors.user_id }"
                            :disabled="isLocked('user_id')"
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

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'etatRealisationTaches'" x-cloak>
            @include('PkgRealisationTache::etatRealisationTache._index', [
                'isMany' => true,
                'channel' => 'formateur.etatRealisationTaches',
                'modalIdPrefix' => 'formateur-etatRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['formateur_id'],
                'workflowTaches' => $workflowTaches ?? collect(),
                'sysColors' => $sysColors ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'etatRealisationTachePermissions' => $etatRealisationTachePermissions ?? ($permissions ?? []),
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
