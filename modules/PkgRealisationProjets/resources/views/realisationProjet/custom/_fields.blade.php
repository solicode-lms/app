@extends('PkgRealisationProjets::realisationProjet._fields')

@php
    $channel = $channel ?? 'realisationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-realisationTache') ? [
            'channel' => $channel . '.realisationTaches',
            'foreignKey' => 'realisation_projet_id',
            'tab' => 'realisationTaches',
        ] : null),
        (auth()->user()?->can('index-realisationUaProjet') ? [
            'channel' => $channel . '.realisationUaProjets',
            'foreignKey' => 'RealisationTache.realisation_projet_id',
            'tab' => 'realisationUaProjets',
        ] : null),
        (auth()->user()?->can('index-realisationUaPrototype') ? [
            'channel' => $channel . '.realisationUaPrototypes',
            'foreignKey' => 'RealisationTache.realisation_projet_id',
            'tab' => 'realisationUaPrototypes',
        ] : null),
        (auth()->user()?->can('index-livrablesRealisation') ? [
            'channel' => $channel . '.livrablesRealisations',
            'foreignKey' => 'realisation_projet_id',
            'tab' => 'livrablesRealisations',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'realisationProjet',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1150,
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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationProjets::realisationProjet.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets ActiveUI disponibles en mode Édition --}}
        @if(count($resolvedHasMany) > 0)
        <div class="aui-tabs shrink-0 px-5 pt-2" role="tablist" x-show="mode === 'edit'" x-cloak>
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'main' }"
                    :aria-selected="(activeTab === 'main').toString()"
                    @click="activeTab = 'main'">
                <i class="fas fa-laptop text-xs"></i>
                <span>{{ __('PkgRealisationProjets::realisationProjet.singular') }}</span>
            </button>
            @can('index-realisationTache')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'realisationTaches' }"
                    :aria-selected="(activeTab === 'realisationTaches').toString()"
                    @click="activeTab = 'realisationTaches'">
                <i class="fas fa-laptop-code text-xs"></i>
                <span>{{ __('PkgRealisationTache::realisationTache.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaProjet')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'realisationUaProjets' }"
                    :aria-selected="(activeTab === 'realisationUaProjets').toString()"
                    @click="activeTab = 'realisationUaProjets'">
                <i class="fas fa-cogs text-xs"></i>
                <span>{{ __('PkgApprentissage::realisationUaProjet.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaPrototype')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'realisationUaPrototypes' }"
                    :aria-selected="(activeTab === 'realisationUaPrototypes').toString()"
                    @click="activeTab = 'realisationUaPrototypes'">
                <i class="fas fa-cog text-xs"></i>
                <span>{{ __('PkgApprentissage::realisationUaPrototype.plural') }}</span>
            </button>
            @endcan
            @can('index-livrablesRealisation')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'livrablesRealisations' }"
                    :aria-selected="(activeTab === 'livrablesRealisations').toString()"
                    @click="activeTab = 'livrablesRealisations'">
                <i class="fas fa-file-code text-xs"></i>
                <span>{{ __('PkgRealisationProjets::livrablesRealisation.plural') }}</span>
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

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <div class="md:col-span-12" x-show="canEditField('affectation_projet_id')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk' && !isLocked('affectation_projet_id')"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="affectation_projet_id"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_affectation_projet_id"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_affectation_projet_id" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.singular')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <select
                                id="{{ $modalIdPrefix }}_affectation_projet_id"
                                name="affectation_projet_id"
                                class="aui-select select2"
                                :class="{ 'aui-input-error': errors.affectation_projet_id }"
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

                            <p class="aui-error" x-show="errors.affectation_projet_id" x-text="errors.affectation_projet_id?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('apprenant_id')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk' && !isLocked('apprenant_id')"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="apprenant_id"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_apprenant_id"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_apprenant_id" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgApprenants::apprenant.singular')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <select
                                id="{{ $modalIdPrefix }}_apprenant_id"
                                name="apprenant_id"
                                class="aui-select select2"
                                :class="{ 'aui-input-error': errors.apprenant_id }"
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

                            <p class="aui-error" x-show="errors.apprenant_id" x-text="errors.apprenant_id?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('etats_realisation_projet_id')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk' && !isLocked('etats_realisation_projet_id')"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="etats_realisation_projet_id"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_etats_realisation_projet_id"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_etats_realisation_projet_id" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.singular')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <select
                                id="{{ $modalIdPrefix }}_etats_realisation_projet_id"
                                name="etats_realisation_projet_id"
                                class="aui-select select2 select2Color"
                                :class="{ 'aui-input-error': errors.etats_realisation_projet_id }"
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

                            <p class="aui-error" x-show="errors.etats_realisation_projet_id" x-text="errors.etats_realisation_projet_id?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('note_cache')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="note_cache"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_note_cache"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_note_cache" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.note_cache')) }}</span>
                                </label>
                            </div>
                            <input
                                id="{{ $modalIdPrefix }}_note_cache"
                                name="note_cache"
                                type="number"
                                step="0.01"
                                class="aui-input aui-tabular"
                                :class="{ 'aui-input-error': errors.note_cache }"
                                :readonly="isReadOnly('note_cache')"
                                :disabled="isLocked('note_cache')"
                                placeholder="{{ __('PkgRealisationProjets::realisationProjet.note_cache') }}"
                                x-model="form.note_cache"
                                @input="markBulkField('note_cache')"
                            >

                            <p class="aui-error" x-show="errors.note_cache" x-text="errors.note_cache?.[0]"></p>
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
                                    <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_debut')) }}</span>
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
                                    <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_fin')) }}</span>
                                </label>
                            </div>
                            <input
                                id="{{ $modalIdPrefix }}_date_fin"
                                name="date_fin"
                                type="text"
                                class="aui-input datetimepicker"
                                :class="{ 'aui-input-error': errors.date_fin }"
                                :readonly="isReadOnly('date_fin')"
                                :disabled="isLocked('date_fin')"
                                placeholder="YYYY-MM-DD HH:mm"
                                x-model="form.date_fin"
                                @input="markBulkField('date_fin')"
                            >

                            <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('bareme_cache')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="bareme_cache"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_bareme_cache"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_bareme_cache" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.bareme_cache')) }}</span>
                                </label>
                            </div>
                            <input
                                id="{{ $modalIdPrefix }}_bareme_cache"
                                name="bareme_cache"
                                type="number"
                                step="0.01"
                                class="aui-input aui-tabular"
                                :class="{ 'aui-input-error': errors.bareme_cache }"
                                :readonly="isReadOnly('bareme_cache')"
                                :disabled="isLocked('bareme_cache')"
                                placeholder="{{ __('PkgRealisationProjets::realisationProjet.bareme_cache') }}"
                                x-model="form.bareme_cache"
                                @input="markBulkField('bareme_cache')"
                            >

                            <p class="aui-error" x-show="errors.bareme_cache" x-text="errors.bareme_cache?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('progression_execution_cache')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="progression_execution_cache"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_progression_execution_cache"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_progression_execution_cache" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.progression_execution_cache')) }}</span>
                                </label>
                            </div>
                            <input
                                id="{{ $modalIdPrefix }}_progression_execution_cache"
                                name="progression_execution_cache"
                                type="number"
                                step="0.01"
                                class="aui-input aui-tabular"
                                :class="{ 'aui-input-error': errors.progression_execution_cache }"
                                :readonly="isReadOnly('progression_execution_cache')"
                                :disabled="isLocked('progression_execution_cache')"
                                placeholder="{{ __('PkgRealisationProjets::realisationProjet.progression_execution_cache') }}"
                                x-model="form.progression_execution_cache"
                                @input="markBulkField('progression_execution_cache')"
                            >

                            <p class="aui-error" x-show="errors.progression_execution_cache" x-text="errors.progression_execution_cache?.[0]"></p>
                        </div>
                    </div>
                </form>
            </div>

            @can('index-realisationTache')
            {{-- Onglet secondaire : Réalisations des tâches --}}
            <div x-show="mode === 'edit' && activeTab === 'realisationTaches'" x-cloak>
                @include('PkgRealisationTache::realisationTache._index', [
                    'isMany' => true,
                    'channel' => $channel . '.realisationTaches',
                    'modalIdPrefix' => $modalIdPrefix . '-realisationTaches',
                    'includeModals' => false,
                    'lockedFields' => ['realisation_projet_id'],
                    'taches' => $taches ?? collect(),
                    'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
                    'realisationProjets' => $realisationProjets ?? collect(),
                    'tacheAffectations' => $tacheAffectations ?? collect(),
                    'realisationTachePermissions' => $realisationTachePermissions ?? ($permissions ?? []),
                ])
            </div>
            @endcan

            @can('index-realisationUaProjet')
            {{-- Onglet secondaire : Évaluation des UA Projet du projet --}}
            <div x-show="mode === 'edit' && activeTab === 'realisationUaProjets'" x-cloak>
                @include('PkgApprentissage::realisationUaProjet._index', [
                    'isMany' => true,
                    'channel' => $channel . '.realisationUaProjets',
                    'modalIdPrefix' => $modalIdPrefix . '-realisationUaProjets',
                    'includeModals' => false,
                    'lockedFields' => ['RealisationTache.realisation_projet_id'],
                    'realisationTaches' => collect(),
                    'realisationUas' => $realisationUas ?? collect(),
                    'realisationUaProjetPermissions' => $realisationUaProjetPermissions ?? ($permissions ?? []),
                ])
            </div>
            @endcan

            @can('index-realisationUaPrototype')
            {{-- Onglet secondaire : Évaluation des UA Prototype du projet --}}
            <div x-show="mode === 'edit' && activeTab === 'realisationUaPrototypes'" x-cloak>
                @include('PkgApprentissage::realisationUaPrototype._index', [
                    'isMany' => true,
                    'channel' => $channel . '.realisationUaPrototypes',
                    'modalIdPrefix' => $modalIdPrefix . '-realisationUaPrototypes',
                    'includeModals' => false,
                    'lockedFields' => ['RealisationTache.realisation_projet_id'],
                    'realisationTaches' => collect(),
                    'realisationUas' => $realisationUas ?? collect(),
                    'reponseQcms' => $reponseQcms ?? collect(),
                    'realisationUaPrototypePermissions' => $realisationUaPrototypePermissions ?? ($permissions ?? []),
                ])
            </div>
            @endcan

            @can('index-livrablesRealisation')
            {{-- Onglet secondaire : Livrables réalisés --}}
            <div x-show="mode === 'edit' && activeTab === 'livrablesRealisations'" x-cloak>
                @include('PkgRealisationProjets::livrablesRealisation._index', [
                    'isMany' => true,
                    'channel' => $channel . '.livrablesRealisations',
                    'modalIdPrefix' => $modalIdPrefix . '-livrablesRealisations',
                    'includeModals' => false,
                    'lockedFields' => ['realisation_projet_id'],
                    'livrables' => $livrables ?? collect(),
                    'realisationProjets' => $realisationProjets ?? collect(),
                    'livrablesRealisationPermissions' => $livrablesRealisationPermissions ?? ($permissions ?? []),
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

        <div class="aui-modal-footer justify-end" x-show="mode === 'edit' && activeTab !== 'main'" x-cloak>
            <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </div>
</x-ui.modal>
@endsection
