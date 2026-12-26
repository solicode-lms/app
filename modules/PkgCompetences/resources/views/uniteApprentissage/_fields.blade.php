{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'uniteApprentissage';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'uniteApprentissage',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'uniteApprentissage.chapitres',
                'foreignKey' => 'unite_apprentissage_id',
                'tab' => 'chapitres',
            ],
            [
                'channel' => 'uniteApprentissage.critereEvaluations',
                'foreignKey' => 'unite_apprentissage_id',
                'tab' => 'critereEvaluations',
            ],
            [
                'channel' => 'uniteApprentissage.questions',
                'foreignKey' => 'unite_apprentissage_id',
                'tab' => 'questions',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCompetences::uniteApprentissage.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCompetences::uniteApprentissage.singular'),
        'bulkTitlePrefix' => __('PkgCompetences::uniteApprentissage.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'uniteApprentissage_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'ordre' => '',
            'code' => '',
            'type_ua' => '',
            'nom' => '',
            'micro_competence_id' => '',
            'lien' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('uniteApprentissages.store'),
            'update' => route('uniteApprentissages.update', ['uniteApprentissage' => ':id']),
            'show' => route('uniteApprentissages.show', ['uniteApprentissage' => ':id']),
            'bulkUpdate' => route('uniteApprentissages.bulkUpdate'),
            'dataCalcul' => route('uniteApprentissages.dataCalcul'),
        ],
    ];
@endphp

@section('uniteApprentissage-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCompetences::uniteApprentissage.singular')"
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
                <i class="fas fa-puzzle-piece"></i>
                <span>{{ __('PkgCompetences::uniteApprentissage.singular') }}</span>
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
                    :style="activeTab === 'critereEvaluations'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'critereEvaluations'">
                <i class="fas fa-check-circle"></i>
                <span>{{ __('PkgCompetences::critereEvaluation.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'questions'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'questions'">
                <i class="fas fa-question"></i>
                <span>{{ __('PkgQcm::question.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('ordre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="ordre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_ordre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_ordre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.ordre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgCompetences::uniteApprentissage.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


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
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.code')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_code"
                        name="code"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.code }"
                        :readonly="isReadOnly('code')"
                        :disabled="isLocked('code')"
                        placeholder="{{ __('PkgCompetences::uniteApprentissage.code') }}"
                        x-model="form.code"
                        @input="markBulkField('code')"
                    >

                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('type_ua')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="type_ua"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_type_ua"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_type_ua" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.type_ua')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_type_ua"
                        name="type_ua"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.type_ua }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('type_ua')"
                        :disabled="isLocked('type_ua')"
                        placeholder="{{ __('PkgCompetences::uniteApprentissage.type_ua') }}"
                        x-model="form.type_ua"
                        @input="markBulkField('type_ua')"
                    >

                    <p class="aui-error" x-show="errors.type_ua" x-text="errors.type_ua?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.nom')) }}</span>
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
                        placeholder="{{ __('PkgCompetences::uniteApprentissage.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('micro_competence_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('micro_competence_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="micro_competence_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_micro_competence_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_micro_competence_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_micro_competence_id"
                        name="micro_competence_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.micro_competence_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('micro_competence_id') || isReadOnly('micro_competence_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($microCompetences ?? collect()) as $microCompetence)
                            <option value="{{ $microCompetence->id }}">
                                {{ $microCompetence }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.micro_competence_id" x-text="errors.micro_competence_id?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('lien')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="lien"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_lien"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_lien" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.lien')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_lien"
                        name="lien"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.lien }"
                        :readonly="isReadOnly('lien')"
                        :disabled="isLocked('lien')"
                        placeholder="{{ __('PkgCompetences::uniteApprentissage.lien') }}"
                        x-model="form.lien"
                        @input="markBulkField('lien')"
                    >

                    <p class="aui-error" x-show="errors.lien" x-text="errors.lien?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.description')) }}</span>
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



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'chapitres'" x-cloak>
            @include('PkgCompetences::chapitre._index', [
                'isMany' => true,
                'channel' => 'uniteApprentissage.chapitres',
                'modalIdPrefix' => 'uniteApprentissage-chapitres',
                'includeModals' => false,
                'lockedFields' => ['unite_apprentissage_id'],
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'chapitrePermissions' => $chapitrePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'critereEvaluations'" x-cloak>
            @include('PkgCompetences::critereEvaluation._index', [
                'isMany' => true,
                'channel' => 'uniteApprentissage.critereEvaluations',
                'modalIdPrefix' => 'uniteApprentissage-critereEvaluations',
                'includeModals' => false,
                'lockedFields' => ['unite_apprentissage_id'],
                'phaseEvaluations' => $phaseEvaluations ?? collect(),
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'critereEvaluationPermissions' => $critereEvaluationPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'questions'" x-cloak>
            @include('PkgQcm::question._index', [
                'isMany' => true,
                'channel' => 'uniteApprentissage.questions',
                'modalIdPrefix' => 'uniteApprentissage-questions',
                'includeModals' => false,
                'lockedFields' => ['unite_apprentissage_id'],
                'qcms' => $qcms ?? collect(),
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'questionPermissions' => $questionPermissions ?? ($permissions ?? []),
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
            unset($this->sections['uniteApprentissage-form']);
        }, $__env, $__env))();
    }
@endphp
