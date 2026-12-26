{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'groupe';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'groupe',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'groupe.affectationProjets',
                'foreignKey' => 'groupe_id',
                'tab' => 'affectationProjets',
            ],
            [
                'channel' => 'groupe.bordereauxOfficiels',
                'foreignKey' => 'groupe_id',
                'tab' => 'bordereauxOfficiels',
            ],
            [
                'channel' => 'groupe.projets',
                'foreignKey' => 'groupe_id',
                'tab' => 'projets',
            ],
            [
                'channel' => 'groupe.seancePlannings',
                'foreignKey' => 'groupe_id',
                'tab' => 'seancePlannings',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprenants::groupe.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprenants::groupe.singular'),
        'bulkTitlePrefix' => __('PkgApprenants::groupe.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'groupe_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'code' => '',
            'nom' => '',
            'description' => '',
            'filiere_id' => '',
            'annee_formation_id' => '',
            'apprenants' => [],
            'formateurs' => [],
        ],
        'urls' => [
            'store' => route('groupes.store'),
            'update' => route('groupes.update', ['groupe' => ':id']),
            'show' => route('groupes.show', ['groupe' => ':id']),
            'bulkUpdate' => route('groupes.bulkUpdate'),
            'dataCalcul' => route('groupes.dataCalcul'),
        ],
    ];
@endphp

@section('groupe-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgApprenants::groupe.singular')"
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
                <i class="fas fa-users"></i>
                <span>{{ __('PkgApprenants::groupe.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'affectationProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'affectationProjets'">
                <i class="fas fa-calendar-check"></i>
                <span>{{ __('PkgRealisationProjets::affectationProjet.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'bordereauxOfficiels'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'bordereauxOfficiels'">
                <i class="fas fa-table"></i>
                <span>{{ __('PkgTableauBord::bordereauxOfficiel.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'projets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'projets'">
                <i class="fas fa-rocket"></i>
                <span>{{ __('PkgCreationProjet::projet.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'seancePlannings'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'seancePlannings'">
                <i class="fas fa-clock"></i>
                <span>{{ __('PkgAbsences::seancePlanning.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('code')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="code"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_code"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_code" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.code')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_code"
                        name="code"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.code }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('code')"
                        :disabled="isLocked('code')"
                        placeholder="{{ __('PkgApprenants::groupe.code') }}"
                        x-model="form.code"
                        @input="markBulkField('code')"
                    >

                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgApprenants::groupe.nom')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nom"
                        name="nom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.nom }"
                        :readonly="isReadOnly('nom')"
                        :disabled="isLocked('nom')"
                        placeholder="{{ __('PkgApprenants::groupe.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('description')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="description"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_description"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_description" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.description')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.description }"
                        :readonly="isReadOnly('description')"
                        :disabled="isLocked('description')"
                        x-model="form.description"
                        @input="markBulkField('description')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('filiere_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('filiere_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="filiere_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_filiere_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_filiere_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::filiere.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_filiere_id"
                        name="filiere_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.filiere_id }"
                        :disabled="isLocked('filiere_id') || isReadOnly('filiere_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($filieres ?? collect()) as $filiere)
                            <option value="{{ $filiere->id }}">
                                {{ $filiere }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.filiere_id" x-text="errors.filiere_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('annee_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('annee_formation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="annee_formation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_annee_formation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_annee_formation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_annee_formation_id"
                        name="annee_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.annee_formation_id }"
                        :disabled="isLocked('annee_formation_id') || isReadOnly('annee_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($anneeFormations ?? collect()) as $anneeFormation)
                            <option value="{{ $anneeFormation->id }}">
                                {{ $anneeFormation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.annee_formation_id" x-text="errors.annee_formation_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('apprenants')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="apprenants"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_apprenants"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_apprenants" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_apprenants"
                        name="apprenants[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.apprenants }"
                        :disabled="isLocked('apprenants') || isReadOnly('apprenants')"
                        multiple="multiple"
                    >
                        @foreach(($apprenants ?? collect()) as $apprenant)
                            <option value="{{ $apprenant->id }}">
                                {{ $apprenant }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.apprenants" x-text="errors.apprenants?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('formateurs')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="formateurs"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_formateurs"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_formateurs" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::formateur.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_formateurs"
                        name="formateurs[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.formateurs }"
                        :disabled="isLocked('formateurs') || isReadOnly('formateurs')"
                        multiple="multiple"
                    >
                        @foreach(($formateurs ?? collect()) as $formateur)
                            <option value="{{ $formateur->id }}">
                                {{ $formateur }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.formateurs" x-text="errors.formateurs?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'affectationProjets'" x-cloak>
            @include('PkgRealisationProjets::affectationProjet._index', [
                'isMany' => true,
                'channel' => 'groupe.affectationProjets',
                'modalIdPrefix' => 'groupe-affectationProjets',
                'includeModals' => false,
                'lockedFields' => ['groupe_id'],
                'projets' => $projets ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'evaluateurs' => $evaluateurs ?? collect(),
                'affectationProjetPermissions' => $affectationProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'bordereauxOfficiels'" x-cloak>
            @include('PkgTableauBord::bordereauxOfficiel._index', [
                'isMany' => true,
                'channel' => 'groupe.bordereauxOfficiels',
                'modalIdPrefix' => 'groupe-bordereauxOfficiels',
                'includeModals' => false,
                'lockedFields' => ['groupe_id'],
                'modules' => $modules ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'genereParUsers' => $genereParUsers ?? collect(),
                'bordereauxOfficielPermissions' => $bordereauxOfficielPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'projets'" x-cloak>
            @include('PkgCreationProjet::projet._index', [
                'isMany' => true,
                'channel' => 'groupe.projets',
                'modalIdPrefix' => 'groupe-projets',
                'includeModals' => false,
                'lockedFields' => ['groupe_id'],
                'filieres' => $filieres ?? collect(),
                'groupes' => $groupes ?? collect(),
                'sessionFormations' => $sessionFormations ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'projetPermissions' => $projetPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'seancePlannings'" x-cloak>
            @include('PkgAbsences::seancePlanning._index', [
                'isMany' => true,
                'channel' => 'groupe.seancePlannings',
                'modalIdPrefix' => 'groupe-seancePlannings',
                'includeModals' => false,
                'lockedFields' => ['groupe_id'],
                'emploiTemps' => $emploiTemps ?? collect(),
                'groupes' => $groupes ?? collect(),
                'seancePlanningPermissions' => $seancePlanningPermissions ?? ($permissions ?? []),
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
            unset($this->sections['groupe-form']);
        }, $__env, $__env))();
    }
@endphp
