{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'apprenant';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'apprenant',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'apprenant.realisationCompetences',
                'foreignKey' => 'apprenant_id',
                'tab' => 'realisationCompetences',
            ],
            [
                'channel' => 'apprenant.realisationMicroCompetences',
                'foreignKey' => 'apprenant_id',
                'tab' => 'realisationMicroCompetences',
            ],
            [
                'channel' => 'apprenant.presences',
                'foreignKey' => 'apprenant_id',
                'tab' => 'presences',
            ],
            [
                'channel' => 'apprenant.realisationModules',
                'foreignKey' => 'apprenant_id',
                'tab' => 'realisationModules',
            ],
            [
                'channel' => 'apprenant.realisationQcms',
                'foreignKey' => 'apprenant_id',
                'tab' => 'realisationQcms',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprenants::apprenant.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprenants::apprenant.singular'),
        'bulkTitlePrefix' => __('PkgApprenants::apprenant.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'apprenant_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'nom' => '',
            'nom_arab' => '',
            'prenom' => '',
            'prenom_arab' => '',
            'cin' => '',
            'date_naissance' => '',
            'sexe' => '',
            'nationalite_id' => '',
            'lieu_naissance' => '',
            'niveaux_scolaire_id' => '',
            'tele_num' => '',
            'user_id' => '',
            'equipeProjets' => [],
            'sousGroupes' => [],
            'matricule' => '',
            'groupes' => [],
            'date_inscription' => '',
            'actif' => false,
        ],
        'urls' => [
            'store' => route('apprenants.store'),
            'update' => route('apprenants.update', ['apprenant' => ':id']),
            'show' => route('apprenants.show', ['apprenant' => ':id']),
            'bulkUpdate' => route('apprenants.bulkUpdate'),
            'dataCalcul' => route('apprenants.dataCalcul'),
        ],
    ];
@endphp

@section('apprenant-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgApprenants::apprenant.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        <div x-show="mode === 'edit'"
             x-cloak
             class="flex shrink-0 items-center gap-1 border-b px-5 pt-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'main'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'main'">
                <i class="fas fa-id-card"></i>
                <span>{{ __('PkgApprenants::apprenant.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationCompetences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationCompetences'">
                <i class="fas fa-award"></i>
                <span>{{ __('PkgApprentissage::realisationCompetence.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationMicroCompetences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationMicroCompetences'">
                <i class="fas fa-certificate"></i>
                <span>{{ __('PkgApprentissage::realisationMicroCompetence.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'presences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'presences'">
                <i class="fas fa-user-check"></i>
                <span>{{ __('PkgAbsences::presence.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationModules'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationModules'">
                <i class="fas fa-medal"></i>
                <span>{{ __('PkgApprentissage::realisationModule.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationQcms'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationQcms'">
                <i class="fas fa-flask"></i>
                <span>{{ __('PkgQcm::realisationQcm.plural') }}</span>
            </button>
        </div>

        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
        <div x-show="activeTab === 'main'">
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form space-y-4"
              @submit.prevent="submit()"
              novalidate>
            <div x-show="generalError"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
                <span x-text="generalError"></span>
            </div>

            <div x-show="mode === 'bulk'"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                <span>{{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}</span>
            </div>

            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('État Civil') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-3" x-show="canEditField('nom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.nom')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nom"
                        name="nom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.nom }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('nom')"
                        :disabled="isLocked('nom')"
                        placeholder="{{ __('PkgApprenants::apprenant.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('nom_arab')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nom_arab"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nom_arab"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nom_arab" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.nom_arab')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nom_arab"
                        name="nom_arab"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.nom_arab }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('nom_arab')"
                        :disabled="isLocked('nom_arab')"
                        placeholder="{{ __('PkgApprenants::apprenant.nom_arab') }}"
                        x-model="form.nom_arab"
                        @input="markBulkField('nom_arab')"
                    >

                    <p class="aui-error" x-show="errors.nom_arab" x-text="errors.nom_arab?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('prenom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="prenom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_prenom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_prenom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.prenom')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_prenom"
                        name="prenom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.prenom }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('prenom')"
                        :disabled="isLocked('prenom')"
                        placeholder="{{ __('PkgApprenants::apprenant.prenom') }}"
                        x-model="form.prenom"
                        @input="markBulkField('prenom')"
                    >

                    <p class="aui-error" x-show="errors.prenom" x-text="errors.prenom?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('prenom_arab')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="prenom_arab"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_prenom_arab"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_prenom_arab" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.prenom_arab')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_prenom_arab"
                        name="prenom_arab"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.prenom_arab }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('prenom_arab')"
                        :disabled="isLocked('prenom_arab')"
                        placeholder="{{ __('PkgApprenants::apprenant.prenom_arab') }}"
                        x-model="form.prenom_arab"
                        @input="markBulkField('prenom_arab')"
                    >

                    <p class="aui-error" x-show="errors.prenom_arab" x-text="errors.prenom_arab?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('cin')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="cin"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_cin"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_cin" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.cin')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_cin"
                        name="cin"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.cin }"
                        :readonly="isReadOnly('cin')"
                        :disabled="isLocked('cin')"
                        placeholder="{{ __('PkgApprenants::apprenant.cin') }}"
                        x-model="form.cin"
                        @input="markBulkField('cin')"
                    >

                    <p class="aui-error" x-show="errors.cin" x-text="errors.cin?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('date_naissance')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_naissance"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_naissance"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_naissance" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.date_naissance')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_naissance"
                        name="date_naissance"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_naissance }"
                        :readonly="isReadOnly('date_naissance')"
                        :disabled="isLocked('date_naissance')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_naissance"
                        @input="markBulkField('date_naissance')"
                    >

                    <p class="aui-error" x-show="errors.date_naissance" x-text="errors.date_naissance?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('sexe')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sexe"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sexe"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sexe" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.sexe')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_sexe"
                        name="sexe"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.sexe }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('sexe')"
                        :disabled="isLocked('sexe')"
                        placeholder="{{ __('PkgApprenants::apprenant.sexe') }}"
                        x-model="form.sexe"
                        @input="markBulkField('sexe')"
                    >

                    <p class="aui-error" x-show="errors.sexe" x-text="errors.sexe?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('nationalite_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('nationalite_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nationalite_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nationalite_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nationalite_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::nationalite.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_nationalite_id"
                        name="nationalite_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.nationalite_id }"
                        :disabled="isLocked('nationalite_id') || isReadOnly('nationalite_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($nationalites ?? collect()) as $nationalite)
                            <option value="{{ $nationalite->id }}">
                                {{ $nationalite }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.nationalite_id" x-text="errors.nationalite_id?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('lieu_naissance')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="lieu_naissance"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_lieu_naissance"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_lieu_naissance" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.lieu_naissance')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_lieu_naissance"
                        name="lieu_naissance"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.lieu_naissance }"
                        :readonly="isReadOnly('lieu_naissance')"
                        :disabled="isLocked('lieu_naissance')"
                        placeholder="{{ __('PkgApprenants::apprenant.lieu_naissance') }}"
                        x-model="form.lieu_naissance"
                        @input="markBulkField('lieu_naissance')"
                    >

                    <p class="aui-error" x-show="errors.lieu_naissance" x-text="errors.lieu_naissance?.[0]"></p>
                </div>


                <div class="md:col-span-9" x-show="canEditField('niveaux_scolaire_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('niveaux_scolaire_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="niveaux_scolaire_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_niveaux_scolaire_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_niveaux_scolaire_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::niveauxScolaire.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_niveaux_scolaire_id"
                        name="niveaux_scolaire_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.niveaux_scolaire_id }"
                        :disabled="isLocked('niveaux_scolaire_id') || isReadOnly('niveaux_scolaire_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($niveauxScolaires ?? collect()) as $niveauxScolaire)
                            <option value="{{ $niveauxScolaire->id }}">
                                {{ $niveauxScolaire }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.niveaux_scolaire_id" x-text="errors.niveaux_scolaire_id?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Informations de Contact') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('tele_num')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="tele_num"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_tele_num"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_tele_num" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.tele_num')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_tele_num"
                        name="tele_num"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.tele_num }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('tele_num')"
                        :disabled="isLocked('tele_num')"
                        placeholder="{{ __('PkgApprenants::apprenant.tele_num') }}"
                        x-model="form.tele_num"
                        @input="markBulkField('tele_num')"
                    >

                    <p class="aui-error" x-show="errors.tele_num" x-text="errors.tele_num?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('user_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('user_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="user_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_user_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_user_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_user_id"
                        name="user_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.user_id }"
                        :disabled="isLocked('user_id') || isReadOnly('user_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($users ?? collect()) as $user)
                            <option value="{{ $user->id }}">
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Informations Académiques') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('matricule')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="matricule"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_matricule"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_matricule" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.matricule')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_matricule"
                        name="matricule"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.matricule }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('matricule')"
                        :disabled="isLocked('matricule')"
                        placeholder="{{ __('PkgApprenants::apprenant.matricule') }}"
                        x-model="form.matricule"
                        @input="markBulkField('matricule')"
                    >

                    <p class="aui-error" x-show="errors.matricule" x-text="errors.matricule?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('groupes')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="groupes"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_groupes"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_groupes" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_groupes"
                        name="groupes[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.groupes }"
                        :disabled="isLocked('groupes') || isReadOnly('groupes')"
                        multiple="multiple"
                    >
                        @foreach(($groupes ?? collect()) as $groupe)
                            <option value="{{ $groupe->id }}">
                                {{ $groupe }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.groupes" x-text="errors.groupes?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_inscription')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_inscription"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_inscription"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_inscription" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.date_inscription')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_inscription"
                        name="date_inscription"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_inscription }"
                        :readonly="isReadOnly('date_inscription')"
                        :disabled="isLocked('date_inscription')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_inscription"
                        @input="markBulkField('date_inscription')"
                    >

                    <p class="aui-error" x-show="errors.date_inscription" x-text="errors.date_inscription?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('actif')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="actif"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_actif"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_actif" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.actif')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_actif" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_actif"
                            name="actif"
                            :disabled="isLocked('actif') || isReadOnly('actif')"
                            x-model="form.actif"
                            @change="markBulkField('actif')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.actif" x-text="errors.actif?.[0]"></p>
                </div>



            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('equipeProjets')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="equipeProjets"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_equipeProjets"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_equipeProjets" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_equipeProjets"
                        name="equipeProjets[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.equipeProjets }"
                        :disabled="isLocked('equipeProjets') || isReadOnly('equipeProjets')"
                        multiple="multiple"
                    >
                        @foreach(($equipeProjets ?? collect()) as $equipeProjet)
                            <option value="{{ $equipeProjet->id }}" data-color="{{ $equipeProjet->sysColor?->hex }}">
                                {{ $equipeProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.equipeProjets" x-text="errors.equipeProjets?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('sousGroupes')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sousGroupes"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sousGroupes"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sousGroupes" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::sousGroupe.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_sousGroupes"
                        name="sousGroupes[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.sousGroupes }"
                        :disabled="isLocked('sousGroupes') || isReadOnly('sousGroupes')"
                        multiple="multiple"
                    >
                        @foreach(($sousGroupes ?? collect()) as $sousGroupe)
                            <option value="{{ $sousGroupe->id }}">
                                {{ $sousGroupe }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.sousGroupes" x-text="errors.sousGroupes?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationCompetences'" x-cloak>
            @include('PkgApprentissage::realisationCompetence._index', [
                'isMany' => true,
                'channel' => 'apprenant.realisationCompetences',
                'modalIdPrefix' => 'apprenant-realisationCompetences',
                'includeModals' => false,
                'lockedFields' => ['apprenant_id'],
                'competences' => $competences ?? collect(),
                'realisationModules' => $realisationModules ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatRealisationCompetences' => $etatRealisationCompetences ?? collect(),
                'realisationCompetencePermissions' => $realisationCompetencePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationMicroCompetences'" x-cloak>
            @include('PkgApprentissage::realisationMicroCompetence._index', [
                'isMany' => true,
                'channel' => 'apprenant.realisationMicroCompetences',
                'modalIdPrefix' => 'apprenant-realisationMicroCompetences',
                'includeModals' => false,
                'lockedFields' => ['apprenant_id'],
                'microCompetences' => $microCompetences ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatRealisationMicroCompetences' => $etatRealisationMicroCompetences ?? collect(),
                'realisationCompetences' => $realisationCompetences ?? collect(),
                'realisationMicroCompetencePermissions' => $realisationMicroCompetencePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'presences'" x-cloak>
            @include('PkgAbsences::presence._index', [
                'isMany' => true,
                'channel' => 'apprenant.presences',
                'modalIdPrefix' => 'apprenant-presences',
                'includeModals' => false,
                'lockedFields' => ['apprenant_id'],
                'seanceFormations' => $seanceFormations ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'presencePermissions' => $presencePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationModules'" x-cloak>
            @include('PkgApprentissage::realisationModule._index', [
                'isMany' => true,
                'channel' => 'apprenant.realisationModules',
                'modalIdPrefix' => 'apprenant-realisationModules',
                'includeModals' => false,
                'lockedFields' => ['apprenant_id'],
                'modules' => $modules ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatRealisationModules' => $etatRealisationModules ?? collect(),
                'realisationModulePermissions' => $realisationModulePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationQcms'" x-cloak>
            @include('PkgQcm::realisationQcm._index', [
                'isMany' => true,
                'channel' => 'apprenant.realisationQcms',
                'modalIdPrefix' => 'apprenant-realisationQcms',
                'includeModals' => false,
                'lockedFields' => ['apprenant_id'],
                'affectationQcmProjets' => $affectationQcmProjets ?? collect(),
                'qcms' => $qcms ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatRealisationQcms' => $etatRealisationQcms ?? collect(),
                'realisationQcmPermissions' => $realisationQcmPermissions ?? ($permissions ?? []),
            ])
        </div>
        </div>

        <div class="aui-modal-footer justify-between" x-show="activeTab === 'main'">
            <span class="hidden text-xs sm:inline-flex sm:items-center sm:gap-1" style="color: var(--aui-text-muted);">
                <kbd class="aui-kbd">Ctrl</kbd>+<kbd class="aui-kbd">S</kbd>
                <span>{{ __('pour enregistrer') }}</span>
            </span>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="submit" form="{{ $modalIdPrefix }}-form" class="aui-btn aui-btn-primary" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </div>

        <div class="aui-modal-footer" x-show="mode === 'edit' && activeTab !== 'main'" x-cloak>
            <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['apprenant-form']);
        }, $__env, $__env))();
    }
@endphp
