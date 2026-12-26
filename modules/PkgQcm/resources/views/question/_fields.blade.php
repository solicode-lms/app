{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'question';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'question',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'question.propositionReponses',
                'foreignKey' => 'question_id',
                'tab' => 'propositionReponses',
            ],
            [
                'channel' => 'question.reponseQcms',
                'foreignKey' => 'question_id',
                'tab' => 'reponseQcms',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgQcm::question.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgQcm::question.singular'),
        'bulkTitlePrefix' => __('PkgQcm::question.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'question_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'enonce' => '',
            'type' => '',
            'is_actif' => false,
            'bareme' => '',
            'qcm_id' => '',
            'unite_apprentissage_id' => '',
        ],
        'urls' => [
            'store' => route('questions.store'),
            'update' => route('questions.update', ['question' => ':id']),
            'show' => route('questions.show', ['question' => ':id']),
            'bulkUpdate' => route('questions.bulkUpdate'),
            'dataCalcul' => route('questions.dataCalcul'),
        ],
    ];
@endphp

@section('question-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgQcm::question.singular')"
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
                <i class="fas fa-question"></i>
                <span>{{ __('PkgQcm::question.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'propositionReponses'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'propositionReponses'">
                <i class="fas fa-list-ul"></i>
                <span>{{ __('PkgQcm::propositionReponse.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'reponseQcms'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'reponseQcms'">
                <i class="fas fa-check-double"></i>
                <span>{{ __('PkgQcm::reponseQcm.plural') }}</span>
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
                <div class="md:col-span-12" x-show="canEditField('enonce')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="enonce"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_enonce"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_enonce" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::question.enonce')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_enonce"
                        name="enonce"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.enonce }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('enonce')"
                        :disabled="isLocked('enonce')"
                        x-model="form.enonce"
                        @input="markBulkField('enonce')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.enonce" x-text="errors.enonce?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('type')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="type"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_type"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_type" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::question.type')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_type"
                        name="type"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.type }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('type')"
                        :disabled="isLocked('type')"
                        placeholder="{{ __('PkgQcm::question.type') }}"
                        x-model="form.type"
                        @input="markBulkField('type')"
                    >

                    <p class="aui-error" x-show="errors.type" x-text="errors.type?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_actif')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_actif"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_actif"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_actif" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::question.is_actif')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_actif" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_actif"
                            name="is_actif"
                            :disabled="isLocked('is_actif') || isReadOnly('is_actif')"
                            x-model="form.is_actif"
                            @change="markBulkField('is_actif')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_actif" x-text="errors.is_actif?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('bareme')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="bareme"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_bareme"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_bareme" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::question.bareme')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_bareme"
                        name="bareme"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.bareme }"
                        :readonly="isReadOnly('bareme')"
                        :disabled="isLocked('bareme')"
                        placeholder="{{ __('PkgQcm::question.bareme') }}"
                        x-model="form.bareme"
                        @input="markBulkField('bareme')"
                    >

                    <p class="aui-error" x-show="errors.bareme" x-text="errors.bareme?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('qcm_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('qcm_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="qcm_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_qcm_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_qcm_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::qcm.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_qcm_id"
                        name="qcm_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.qcm_id }"
                        :disabled="isLocked('qcm_id') || isReadOnly('qcm_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($qcms ?? collect()) as $qcm)
                            <option value="{{ $qcm->id }}">
                                {{ $qcm }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.qcm_id" x-text="errors.qcm_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('unite_apprentissage_id')">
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
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_unite_apprentissage_id"
                        name="unite_apprentissage_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.unite_apprentissage_id }"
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



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'propositionReponses'" x-cloak>
            @include('PkgQcm::propositionReponse._index', [
                'isMany' => true,
                'channel' => 'question.propositionReponses',
                'modalIdPrefix' => 'question-propositionReponses',
                'includeModals' => false,
                'lockedFields' => ['question_id'],
                'questions' => $questions ?? collect(),
                'reponseQcms' => $reponseQcms ?? collect(),
                'propositionReponsePermissions' => $propositionReponsePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'reponseQcms'" x-cloak>
            @include('PkgQcm::reponseQcm._index', [
                'isMany' => true,
                'channel' => 'question.reponseQcms',
                'modalIdPrefix' => 'question-reponseQcms',
                'includeModals' => false,
                'lockedFields' => ['question_id'],
                'realisationQcms' => $realisationQcms ?? collect(),
                'questions' => $questions ?? collect(),
                'propositionReponses' => $propositionReponses ?? collect(),
                'realisationUaPrototypes' => $realisationUaPrototypes ?? collect(),
                'reponseQcmPermissions' => $reponseQcmPermissions ?? ($permissions ?? []),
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
            unset($this->sections['question-form']);
        }, $__env, $__env))();
    }
@endphp
