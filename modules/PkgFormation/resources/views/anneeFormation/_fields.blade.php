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
                'channel' => 'anneeFormation.bordereauxOfficiels',
                'foreignKey' => 'annee_formation_id',
                'tab' => 'bordereauxOfficiels',
            ],
            [
                'channel' => 'anneeFormation.groupes',
                'foreignKey' => 'annee_formation_id',
                'tab' => 'groupes',
            ],
            [
                'channel' => 'anneeFormation.emploiTemps',
                'foreignKey' => 'annee_formation_id',
                'tab' => 'emploiTemps',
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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgFormation::anneeFormation.singular')"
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
                <i class="fas fa-calendar-plus"></i>
                <span>{{ __('PkgFormation::anneeFormation.singular') }}</span>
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
                    :style="activeTab === 'groupes'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'groupes'">
                <i class="fas fa-users"></i>
                <span>{{ __('PkgApprenants::groupe.plural') }}</span>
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
                    :style="activeTab === 'sessionFormations'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'sessionFormations'">
                <i class="fas fa-map"></i>
                <span>{{ __('PkgSessions::sessionFormation.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre')"
                        :disabled="isLocked('titre')"
                        placeholder="{{ __('PkgFormation::anneeFormation.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_debut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_debut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_debut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_debut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.date_debut')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_debut"
                        name="date_debut"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_debut }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_debut')"
                        :disabled="isLocked('date_debut')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_debut"
                        @input="markBulkField('date_debut')"
                    >

                    <p class="aui-error" x-show="errors.date_debut" x-text="errors.date_debut?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_fin')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_fin"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_fin"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_fin" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.date_fin')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_fin"
                        name="date_fin"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_fin }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_fin')"
                        :disabled="isLocked('date_fin')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_fin"
                        @input="markBulkField('date_fin')"
                    >

                    <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
                </div>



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
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'bordereauxOfficiels'" x-cloak>
            @include('PkgTableauBord::bordereauxOfficiel._index', [
                'isMany' => true,
                'channel' => 'anneeFormation.bordereauxOfficiels',
                'modalIdPrefix' => 'anneeFormation-bordereauxOfficiels',
                'includeModals' => false,
                'lockedFields' => ['annee_formation_id'],
                'modules' => $modules ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'genereParUsers' => $genereParUsers ?? collect(),
                'bordereauxOfficielPermissions' => $bordereauxOfficielPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'groupes'" x-cloak>
            @include('PkgApprenants::groupe._index', [
                'isMany' => true,
                'channel' => 'anneeFormation.groupes',
                'modalIdPrefix' => 'anneeFormation-groupes',
                'includeModals' => false,
                'lockedFields' => ['annee_formation_id'],
                'filieres' => $filieres ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'groupePermissions' => $groupePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'emploiTemps'" x-cloak>
            @include('PkgAbsences::emploiTemp._index', [
                'isMany' => true,
                'channel' => 'anneeFormation.emploiTemps',
                'modalIdPrefix' => 'anneeFormation-emploiTemps',
                'includeModals' => false,
                'lockedFields' => ['annee_formation_id'],
                'formateurs' => $formateurs ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'emploiTempPermissions' => $emploiTempPermissions ?? ($permissions ?? []),
            ])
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
            unset($this->sections['anneeFormation-form']);
        }, $__env, $__env))();
    }
@endphp
