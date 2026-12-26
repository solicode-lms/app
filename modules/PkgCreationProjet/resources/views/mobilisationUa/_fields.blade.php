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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCreationProjet::mobilisationUa.singular')"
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
                <i class="fas  fa-seedling"></i>
                <span>{{ __('PkgCreationProjet::mobilisationUa.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'taches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'taches'">
                <i class="fas fa-tasks"></i>
                <span>{{ __('PkgCreationTache::tache.plural') }}</span>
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
                <div class="md:col-span-12" x-show="canEditField('unite_apprentissage_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('unite_apprentissage_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="unite_apprentissage_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_unite_apprentissage_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_unite_apprentissage_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_unite_apprentissage_id"
                        name="unite_apprentissage_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.unite_apprentissage_id }"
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

                    <p class="aui-error" x-show="errors.unite_apprentissage_id" x-text="errors.unite_apprentissage_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('bareme_evaluation_prototype')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="bareme_evaluation_prototype"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_bareme_evaluation_prototype"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_bareme_evaluation_prototype" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::mobilisationUa.bareme_evaluation_prototype')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_bareme_evaluation_prototype"
                        name="bareme_evaluation_prototype"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.bareme_evaluation_prototype }"
                        :readonly="isReadOnly('bareme_evaluation_prototype')"
                        :disabled="isLocked('bareme_evaluation_prototype')"
                        placeholder="{{ __('PkgCreationProjet::mobilisationUa.bareme_evaluation_prototype') }}"
                        x-model="form.bareme_evaluation_prototype"
                        @input="markBulkField('bareme_evaluation_prototype')"
                    >

                    <p class="aui-error" x-show="errors.bareme_evaluation_prototype" x-text="errors.bareme_evaluation_prototype?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('bareme_evaluation_projet')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="bareme_evaluation_projet"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_bareme_evaluation_projet"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_bareme_evaluation_projet" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::mobilisationUa.bareme_evaluation_projet')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_bareme_evaluation_projet"
                        name="bareme_evaluation_projet"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.bareme_evaluation_projet }"
                        :readonly="isReadOnly('bareme_evaluation_projet')"
                        :disabled="isLocked('bareme_evaluation_projet')"
                        placeholder="{{ __('PkgCreationProjet::mobilisationUa.bareme_evaluation_projet') }}"
                        x-model="form.bareme_evaluation_projet"
                        @input="markBulkField('bareme_evaluation_projet')"
                    >

                    <p class="aui-error" x-show="errors.bareme_evaluation_projet" x-text="errors.bareme_evaluation_projet?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('criteres_evaluation_prototype')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="criteres_evaluation_prototype"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_criteres_evaluation_prototype"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_criteres_evaluation_prototype" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::mobilisationUa.criteres_evaluation_prototype')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_criteres_evaluation_prototype"
                        name="criteres_evaluation_prototype"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.criteres_evaluation_prototype }"
                        :readonly="isReadOnly('criteres_evaluation_prototype')"
                        :disabled="isLocked('criteres_evaluation_prototype')"
                        x-model="form.criteres_evaluation_prototype"
                        @input="markBulkField('criteres_evaluation_prototype')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.criteres_evaluation_prototype" x-text="errors.criteres_evaluation_prototype?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('criteres_evaluation_projet')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="criteres_evaluation_projet"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_criteres_evaluation_projet"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_criteres_evaluation_projet" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::mobilisationUa.criteres_evaluation_projet')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_criteres_evaluation_projet"
                        name="criteres_evaluation_projet"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.criteres_evaluation_projet }"
                        :readonly="isReadOnly('criteres_evaluation_projet')"
                        :disabled="isLocked('criteres_evaluation_projet')"
                        x-model="form.criteres_evaluation_projet"
                        @input="markBulkField('criteres_evaluation_projet')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.criteres_evaluation_projet" x-text="errors.criteres_evaluation_projet?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_projet_id"
                        name="projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.projet_id }"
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

                    <p class="aui-error" x-show="errors.projet_id" x-text="errors.projet_id?.[0]"></p>
                </div>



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
            unset($this->sections['mobilisationUa-form']);
        }, $__env, $__env))();
    }
@endphp
