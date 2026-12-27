{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-evaluationRealisationTache') ? [
            'channel' => $channel . '.evaluationRealisationTaches',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'evaluationRealisationTaches',
        ] : null),
        (auth()->user()?->can('index-historiqueRealisationTache') ? [
            'channel' => $channel . '.historiqueRealisationTaches',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'historiqueRealisationTaches',
        ] : null),
        (auth()->user()?->can('index-realisationChapitre') ? [
            'channel' => $channel . '.realisationChapitres',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'realisationChapitres',
        ] : null),
        (auth()->user()?->can('index-realisationUaProjet') ? [
            'channel' => $channel . '.realisationUaProjets',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'realisationUaProjets',
        ] : null),
        (auth()->user()?->can('index-realisationUaPrototype') ? [
            'channel' => $channel . '.realisationUaPrototypes',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'realisationUaPrototypes',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationTache::realisationTache.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        @if(count($resolvedHasMany) > 0)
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
                <i class="fas fa-laptop-code"></i>
                <span>{{ __('PkgRealisationTache::realisationTache.singular') }}</span>
            </button>
            @can('index-evaluationRealisationTache')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'evaluationRealisationTaches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'evaluationRealisationTaches'">
                <i class="fas fa-clipboard-list"></i>
                <span>{{ __('PkgEvaluateurs::evaluationRealisationTache.plural') }}</span>
            </button>
            @endcan
            @can('index-historiqueRealisationTache')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'historiqueRealisationTaches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'historiqueRealisationTaches'">
                <i class="fas fa-history"></i>
                <span>{{ __('PkgRealisationTache::historiqueRealisationTache.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationChapitre')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationChapitres'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationChapitres'">
                <i class="fas fa-code"></i>
                <span>{{ __('PkgApprentissage::realisationChapitre.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaProjet')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationUaProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationUaProjets'">
                <i class="fas fa-cogs"></i>
                <span>{{ __('PkgApprentissage::realisationUaProjet.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaPrototype')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationUaPrototypes'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationUaPrototypes'">
                <i class="fas fa-cog"></i>
                <span>{{ __('PkgApprentissage::realisationUaPrototype.plural') }}</span>
            </button>
            @endcan
        </div>
        @endif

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
                {{ __('Informations générales') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('tache_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('tache_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="tache_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_tache_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_tache_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_tache_id"
                        name="tache_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.tache_id }"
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

                    <p class="aui-error" x-show="errors.tache_id" x-text="errors.tache_id?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('État') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('etat_realisation_tache_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('etat_realisation_tache_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_realisation_tache_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_tache_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_realisation_tache_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_etat_realisation_tache_id"
                        name="etat_realisation_tache_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.etat_realisation_tache_id }"
                        :required="mode !== 'bulk'"
                        data-scope-edit-source-field="tache_id"
                        data-scope-edit-api-url="{{ \Illuminate\Support\Facades\Route::has('etatRealisationTaches.getData') ? route('etatRealisationTaches.getData') : '' }}"
                        data-scope-edit-filter="tache_id"
                        :disabled="isLocked('etat_realisation_tache_id') || isReadOnly('etat_realisation_tache_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($etatRealisationTaches ?? collect()) as $etatRealisationTache)
                            <option value="{{ $etatRealisationTache->id }}" data-color="{{ $etatRealisationTache->sysColor?->hex }}">
                                {{ $etatRealisationTache }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.etat_realisation_tache_id" x-text="errors.etat_realisation_tache_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('note')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="note"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_note"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_note" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.note')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_note"
                        name="note"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.note }"
                        :readonly="isReadOnly('note')"
                        :disabled="isLocked('note')"
                        placeholder="{{ __('PkgRealisationTache::realisationTache.note') }}"
                        x-model="form.note"
                        @input="markBulkField('note')"
                    >

                    <p class="aui-error" x-show="errors.note" x-text="errors.note?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_live_coding')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_live_coding"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_live_coding"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_live_coding" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.is_live_coding')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_live_coding" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_live_coding"
                            name="is_live_coding"
                            :disabled="isLocked('is_live_coding') || isReadOnly('is_live_coding')"
                            x-model="form.is_live_coding"
                            @change="markBulkField('is_live_coding')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_live_coding" x-text="errors.is_live_coding?.[0]"></p>
                </div>



            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Remarques') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('remarques_formateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarques_formateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarques_formateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarques_formateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_formateur')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_remarques_formateur"
                        name="remarques_formateur"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.remarques_formateur }"
                        :readonly="isReadOnly('remarques_formateur')"
                        :disabled="isLocked('remarques_formateur')"
                        x-model="form.remarques_formateur"
                        @input="markBulkField('remarques_formateur')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.remarques_formateur" x-text="errors.remarques_formateur?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('remarques_apprenant')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarques_apprenant"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarques_apprenant"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarques_apprenant" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_apprenant')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_remarques_apprenant"
                        name="remarques_apprenant"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.remarques_apprenant }"
                        :readonly="isReadOnly('remarques_apprenant')"
                        :disabled="isLocked('remarques_apprenant')"
                        x-model="form.remarques_apprenant"
                        @input="markBulkField('remarques_apprenant')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.remarques_apprenant" x-text="errors.remarques_apprenant?.[0]"></p>
                </div>



            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-12" x-show="canEditField('remarque_evaluateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarque_evaluateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarque_evaluateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarque_evaluateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.remarque_evaluateur')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_remarque_evaluateur"
                        name="remarque_evaluateur"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.remarque_evaluateur }"
                        :readonly="isReadOnly('remarque_evaluateur')"
                        :disabled="isLocked('remarque_evaluateur')"
                        x-model="form.remarque_evaluateur"
                        @input="markBulkField('remarque_evaluateur')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.remarque_evaluateur" x-text="errors.remarque_evaluateur?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        @can('index-evaluationRealisationTache')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'evaluationRealisationTaches'" x-cloak>
            @include('PkgEvaluateurs::evaluationRealisationTache._index', [
                'isMany' => true,
                'channel' => $channel . '.evaluationRealisationTaches',
                'modalIdPrefix' => $modalIdPrefix . '-evaluationRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'evaluateurs' => $evaluateurs ?? collect(),
                'evaluationRealisationProjets' => $evaluationRealisationProjets ?? collect(),
                'evaluationRealisationTachePermissions' => $evaluationRealisationTachePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-historiqueRealisationTache')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'historiqueRealisationTaches'" x-cloak>
            @include('PkgRealisationTache::historiqueRealisationTache._index', [
                'isMany' => true,
                'channel' => $channel . '.historiqueRealisationTaches',
                'modalIdPrefix' => $modalIdPrefix . '-historiqueRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'users' => $users ?? collect(),
                'historiqueRealisationTachePermissions' => $historiqueRealisationTachePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-realisationChapitre')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationChapitres'" x-cloak>
            @include('PkgApprentissage::realisationChapitre._index', [
                'isMany' => true,
                'channel' => $channel . '.realisationChapitres',
                'modalIdPrefix' => $modalIdPrefix . '-realisationChapitres',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'chapitres' => $chapitres ?? collect(),
                'etatRealisationChapitres' => $etatRealisationChapitres ?? collect(),
                'realisationUas' => $realisationUas ?? collect(),
                'realisationTaches' => $realisationTaches ?? collect(),
                'realisationChapitrePermissions' => $realisationChapitrePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-realisationUaProjet')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationUaProjets'" x-cloak>
            @include('PkgApprentissage::realisationUaProjet._index', [
                'isMany' => true,
                'channel' => $channel . '.realisationUaProjets',
                'modalIdPrefix' => $modalIdPrefix . '-realisationUaProjets',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'realisationUas' => $realisationUas ?? collect(),
                'realisationUaProjetPermissions' => $realisationUaProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-realisationUaPrototype')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationUaPrototypes'" x-cloak>
            @include('PkgApprentissage::realisationUaPrototype._index', [
                'isMany' => true,
                'channel' => $channel . '.realisationUaPrototypes',
                'modalIdPrefix' => $modalIdPrefix . '-realisationUaPrototypes',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'realisationUas' => $realisationUas ?? collect(),
                'reponseQcms' => $reponseQcms ?? collect(),
                'realisationUaPrototypePermissions' => $realisationUaPrototypePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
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
            unset($this->sections['realisationTache-form']);
        }, $__env, $__env))();
    }
@endphp
