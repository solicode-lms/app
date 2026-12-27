{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'tacheAffectation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-realisationTache') ? [
            'channel' => $channel . '.realisationTaches',
            'foreignKey' => 'tache_affectation_id',
            'tab' => 'realisationTaches',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'tacheAffectation',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::tacheAffectation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::tacheAffectation.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::tacheAffectation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'tacheAffectation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'tache_id' => '',
            'affectation_projet_id' => '',
            'pourcentage_realisation_cache' => 0,
            'seuil_live_coding' => '',
            'apprenant_live_coding_cache' => '',
            'date_fin_live_coding_collectif' => '',
        ],
        'urls' => [
            'store' => route('tacheAffectations.store'),
            'update' => route('tacheAffectations.update', ['tacheAffectation' => ':id']),
            'show' => route('tacheAffectations.show', ['tacheAffectation' => ':id']),
            'bulkUpdate' => route('tacheAffectations.bulkUpdate'),
            'dataCalcul' => route('tacheAffectations.dataCalcul'),
        ],
    ];
@endphp

@section('tacheAffectation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationTache::tacheAffectation.singular')"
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
                <i class="fas fa-table"></i>
                <span>{{ __('PkgRealisationTache::tacheAffectation.singular') }}</span>
            </button>
            @can('index-realisationTache')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationTaches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationTaches'">
                <i class="fas fa-laptop-code"></i>
                <span>{{ __('PkgRealisationTache::realisationTache.plural') }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('affectation_projet_id')">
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


                <div class="md:col-span-6" x-show="canEditField('pourcentage_realisation_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="pourcentage_realisation_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_pourcentage_realisation_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_pourcentage_realisation_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::tacheAffectation.pourcentage_realisation_cache')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_pourcentage_realisation_cache"
                        name="pourcentage_realisation_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.pourcentage_realisation_cache }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('pourcentage_realisation_cache')"
                        :disabled="isLocked('pourcentage_realisation_cache')"
                        placeholder="{{ __('PkgRealisationTache::tacheAffectation.pourcentage_realisation_cache') }}"
                        x-model="form.pourcentage_realisation_cache"
                        @input="markBulkField('pourcentage_realisation_cache')"
                    >

                    <p class="aui-error" x-show="errors.pourcentage_realisation_cache" x-text="errors.pourcentage_realisation_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('seuil_live_coding')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="seuil_live_coding"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_seuil_live_coding"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_seuil_live_coding" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::tacheAffectation.seuil_live_coding')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_seuil_live_coding"
                        name="seuil_live_coding"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.seuil_live_coding }"
                        :readonly="isReadOnly('seuil_live_coding')"
                        :disabled="isLocked('seuil_live_coding')"
                        placeholder="{{ __('PkgRealisationTache::tacheAffectation.seuil_live_coding') }}"
                        x-model="form.seuil_live_coding"
                        @input="markBulkField('seuil_live_coding')"
                    >

                    <p class="aui-error" x-show="errors.seuil_live_coding" x-text="errors.seuil_live_coding?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('apprenant_live_coding_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="apprenant_live_coding_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_apprenant_live_coding_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_apprenant_live_coding_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::tacheAffectation.apprenant_live_coding_cache')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_apprenant_live_coding_cache"
                        name="apprenant_live_coding_cache"
                        rows="4"
                        class="aui-textarea font-mono text-xs"
                        :class="{ 'aui-input-error': errors.apprenant_live_coding_cache }"
                        x-model="form.apprenant_live_coding_cache"
                        @input="markBulkField('apprenant_live_coding_cache')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.apprenant_live_coding_cache" x-text="errors.apprenant_live_coding_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_fin_live_coding_collectif')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_fin_live_coding_collectif"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_fin_live_coding_collectif"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_fin_live_coding_collectif" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::tacheAffectation.date_fin_live_coding_collectif')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_fin_live_coding_collectif"
                        name="date_fin_live_coding_collectif"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_fin_live_coding_collectif }"
                        :readonly="isReadOnly('date_fin_live_coding_collectif')"
                        :disabled="isLocked('date_fin_live_coding_collectif')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_fin_live_coding_collectif"
                        @input="markBulkField('date_fin_live_coding_collectif')"
                    >

                    <p class="aui-error" x-show="errors.date_fin_live_coding_collectif" x-text="errors.date_fin_live_coding_collectif?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        @can('index-realisationTache')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationTaches'" x-cloak>
            @include('PkgRealisationTache::realisationTache._index', [
                'isMany' => true,
                'channel' => $channel . '.realisationTaches',
                'modalIdPrefix' => $modalIdPrefix . '-realisationTaches',
                'includeModals' => false,
                'lockedFields' => ['tache_affectation_id'],
                'taches' => $taches ?? collect(),
                'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
                'realisationProjets' => $realisationProjets ?? collect(),
                'tacheAffectations' => $tacheAffectations ?? collect(),
                'realisationTachePermissions' => $realisationTachePermissions ?? ($permissions ?? []),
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
            unset($this->sections['tacheAffectation-form']);
        }, $__env, $__env))();
    }
@endphp
