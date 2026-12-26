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
                'channel' => 'formateur.chapitres',
                'foreignKey' => 'formateur_id',
                'tab' => 'chapitres',
            ],
            [
                'channel' => 'formateur.etatRealisationTaches',
                'foreignKey' => 'formateur_id',
                'tab' => 'etatRealisationTaches',
            ],
            [
                'channel' => 'formateur.emploiTemps',
                'foreignKey' => 'formateur_id',
                'tab' => 'emploiTemps',
            ],
            [
                'channel' => 'formateur.qcms',
                'foreignKey' => 'formateur_id',
                'tab' => 'qcms',
            ],
            [
                'channel' => 'formateur.suiviAccompagnements',
                'foreignKey' => 'formateur_id',
                'tab' => 'suiviAccompagnements',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::formateur.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::formateur.singular'),
        'bulkTitlePrefix' => __('PkgFormation::formateur.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'formateur_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgFormation::formateur.singular')"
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
                <i class="fas fa-user-tie"></i>
                <span>{{ __('PkgFormation::formateur.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'chapitres'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'chapitres'">
                <i class="fas fa-chalkboard"></i>
                <span>{{ __('PkgCompetences::chapitre.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'etatRealisationTaches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'etatRealisationTaches'">
                <i class="fas fa-check"></i>
                <span>{{ __('PkgRealisationTache::etatRealisationTache.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'emploiTemps'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'emploiTemps'">
                <i class="fas fa-calendar-alt"></i>
                <span>{{ __('PkgAbsences::emploiTemp.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'qcms'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'qcms'">
                <i class="fas fa-file-alt"></i>
                <span>{{ __('PkgQcm::qcm.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'suiviAccompagnements'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'suiviAccompagnements'">
                <i class="fas fa-table"></i>
                <span>{{ __('PkgTableauBord::suiviAccompagnement.plural') }}</span>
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
                            <span>{{ ucfirst(__('PkgFormation::formateur.matricule')) }}</span>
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
                        placeholder="{{ __('PkgFormation::formateur.matricule') }}"
                        x-model="form.matricule"
                        @input="markBulkField('matricule')"
                    >

                    <p class="aui-error" x-show="errors.matricule" x-text="errors.matricule?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('nom')">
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
                            <span>{{ ucfirst(__('PkgFormation::formateur.nom')) }}</span>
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
                        placeholder="{{ __('PkgFormation::formateur.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('prenom')">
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
                            <span>{{ ucfirst(__('PkgFormation::formateur.prenom')) }}</span>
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
                        placeholder="{{ __('PkgFormation::formateur.prenom') }}"
                        x-model="form.prenom"
                        @input="markBulkField('prenom')"
                    >

                    <p class="aui-error" x-show="errors.prenom" x-text="errors.prenom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('specialites')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="specialites"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_specialites"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_specialites" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::specialite.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_specialites"
                        name="specialites[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.specialites }"
                        :disabled="isLocked('specialites') || isReadOnly('specialites')"
                        multiple="multiple"
                    >
                        @foreach(($specialites ?? collect()) as $specialite)
                            <option value="{{ $specialite->id }}">
                                {{ $specialite }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.specialites" x-text="errors.specialites?.[0]"></p>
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


                <div class="md:col-span-6" x-show="canEditField('email')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="email"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_email"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_email" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::formateur.email')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_email"
                        name="email"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.email }"
                        :readonly="isReadOnly('email')"
                        :disabled="isLocked('email')"
                        placeholder="{{ __('PkgFormation::formateur.email') }}"
                        x-model="form.email"
                        @input="markBulkField('email')"
                    >

                    <p class="aui-error" x-show="errors.email" x-text="errors.email?.[0]"></p>
                </div>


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
                            <span>{{ ucfirst(__('PkgFormation::formateur.tele_num')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_tele_num"
                        name="tele_num"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.tele_num }"
                        :readonly="isReadOnly('tele_num')"
                        :disabled="isLocked('tele_num')"
                        placeholder="{{ __('PkgFormation::formateur.tele_num') }}"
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
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'chapitres'" x-cloak>
            @include('PkgCompetences::chapitre._index', [
                'isMany' => true,
                'channel' => 'formateur.chapitres',
                'modalIdPrefix' => 'formateur-chapitres',
                'includeModals' => false,
                'lockedFields' => ['formateur_id'],
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'chapitrePermissions' => $chapitrePermissions ?? ($permissions ?? []),
            ])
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
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'emploiTemps'" x-cloak>
            @include('PkgAbsences::emploiTemp._index', [
                'isMany' => true,
                'channel' => 'formateur.emploiTemps',
                'modalIdPrefix' => 'formateur-emploiTemps',
                'includeModals' => false,
                'lockedFields' => ['formateur_id'],
                'formateurs' => $formateurs ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'emploiTempPermissions' => $emploiTempPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'qcms'" x-cloak>
            @include('PkgQcm::qcm._index', [
                'isMany' => true,
                'channel' => 'formateur.qcms',
                'modalIdPrefix' => 'formateur-qcms',
                'includeModals' => false,
                'lockedFields' => ['formateur_id'],
                'formateurs' => $formateurs ?? collect(),
                'qcmPermissions' => $qcmPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'suiviAccompagnements'" x-cloak>
            @include('PkgTableauBord::suiviAccompagnement._index', [
                'isMany' => true,
                'channel' => 'formateur.suiviAccompagnements',
                'modalIdPrefix' => 'formateur-suiviAccompagnements',
                'includeModals' => false,
                'lockedFields' => ['formateur_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'suiviAccompagnementPermissions' => $suiviAccompagnementPermissions ?? ($permissions ?? []),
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
            unset($this->sections['formateur-form']);
        }, $__env, $__env))();
    }
@endphp
