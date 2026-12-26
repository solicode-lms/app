{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'evaluationRealisationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'evaluationRealisationProjet',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'evaluationRealisationProjet.evaluationRealisationTaches',
                'foreignKey' => 'evaluation_realisation_projet_id',
                'tab' => 'evaluationRealisationTaches',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgEvaluateurs::evaluationRealisationProjet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgEvaluateurs::evaluationRealisationProjet.singular'),
        'bulkTitlePrefix' => __('PkgEvaluateurs::evaluationRealisationProjet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'evaluationRealisationProjet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'realisation_projet_id' => '',
            'evaluateur_id' => '',
            'date_evaluation' => '',
            'etat_evaluation_projet_id' => '',
            'remarques' => '',
        ],
        'urls' => [
            'store' => route('evaluationRealisationProjets.store'),
            'update' => route('evaluationRealisationProjets.update', ['evaluationRealisationProjet' => ':id']),
            'show' => route('evaluationRealisationProjets.show', ['evaluationRealisationProjet' => ':id']),
            'bulkUpdate' => route('evaluationRealisationProjets.bulkUpdate'),
            'dataCalcul' => route('evaluationRealisationProjets.dataCalcul'),
        ],
    ];
@endphp

@section('evaluationRealisationProjet-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgEvaluateurs::evaluationRealisationProjet.singular')"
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
                <i class="fas fa-check-square"></i>
                <span>{{ __('PkgEvaluateurs::evaluationRealisationProjet.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'evaluationRealisationTaches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'evaluationRealisationTaches'">
                <i class="fas fa-clipboard-list"></i>
                <span>{{ __('PkgEvaluateurs::evaluationRealisationTache.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('realisation_projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('realisation_projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisation_projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisation_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisation_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_realisation_projet_id"
                        name="realisation_projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_projet_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('realisation_projet_id') || isReadOnly('realisation_projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationProjets ?? collect()) as $realisationProjet)
                            <option value="{{ $realisationProjet->id }}">
                                {{ $realisationProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.realisation_projet_id" x-text="errors.realisation_projet_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('evaluateur_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('evaluateur_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="evaluateur_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_evaluateur_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_evaluateur_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_evaluateur_id"
                        name="evaluateur_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.evaluateur_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('evaluateur_id') || isReadOnly('evaluateur_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($evaluateurs ?? collect()) as $evaluateur)
                            <option value="{{ $evaluateur->id }}">
                                {{ $evaluateur }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.evaluateur_id" x-text="errors.evaluateur_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_evaluation')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_evaluation"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_evaluation"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_evaluation" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationProjet.date_evaluation')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_evaluation"
                        name="date_evaluation"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_evaluation }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_evaluation')"
                        :disabled="isLocked('date_evaluation')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_evaluation"
                        @input="markBulkField('date_evaluation')"
                    >

                    <p class="aui-error" x-show="errors.date_evaluation" x-text="errors.date_evaluation?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('etat_evaluation_projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('etat_evaluation_projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_evaluation_projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_evaluation_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_evaluation_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::etatEvaluationProjet.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_etat_evaluation_projet_id"
                        name="etat_evaluation_projet_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.etat_evaluation_projet_id }"
                        :disabled="isLocked('etat_evaluation_projet_id') || isReadOnly('etat_evaluation_projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($etatEvaluationProjets ?? collect()) as $etatEvaluationProjet)
                            <option value="{{ $etatEvaluationProjet->id }}" data-color="{{ $etatEvaluationProjet->sysColor?->hex }}">
                                {{ $etatEvaluationProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.etat_evaluation_projet_id" x-text="errors.etat_evaluation_projet_id?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('remarques')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarques"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarques"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarques" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationProjet.remarques')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_remarques"
                        name="remarques"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.remarques }"
                        :readonly="isReadOnly('remarques')"
                        :disabled="isLocked('remarques')"
                        x-model="form.remarques"
                        @input="markBulkField('remarques')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.remarques" x-text="errors.remarques?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'evaluationRealisationTaches'" x-cloak>
            @include('PkgEvaluateurs::evaluationRealisationTache._index', [
                'isMany' => true,
                'channel' => 'evaluationRealisationProjet.evaluationRealisationTaches',
                'modalIdPrefix' => 'evaluationRealisationProjet-evaluationRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['evaluation_realisation_projet_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'evaluateurs' => $evaluateurs ?? collect(),
                'evaluationRealisationProjets' => $evaluationRealisationProjets ?? collect(),
                'evaluationRealisationTachePermissions' => $evaluationRealisationTachePermissions ?? ($permissions ?? []),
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
            unset($this->sections['evaluationRealisationProjet-form']);
        }, $__env, $__env))();
    }
@endphp
