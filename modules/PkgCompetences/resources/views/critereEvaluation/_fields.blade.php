{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'critereEvaluation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'critereEvaluation',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCompetences::critereEvaluation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCompetences::critereEvaluation.singular'),
        'bulkTitlePrefix' => __('PkgCompetences::critereEvaluation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'critereEvaluation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'intitule' => '',
            'bareme' => '',
            'phase_evaluation_id' => '',
            'unite_apprentissage_id' => '',
        ],
        'urls' => [
            'store' => route('critereEvaluations.store'),
            'update' => route('critereEvaluations.update', ['critereEvaluation' => ':id']),
            'show' => route('critereEvaluations.show', ['critereEvaluation' => ':id']),
            'bulkUpdate' => route('critereEvaluations.bulkUpdate'),
            'dataCalcul' => route('critereEvaluations.dataCalcul'),
        ],
    ];
@endphp

@section('critereEvaluation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCompetences::critereEvaluation.singular')"
    size="lg"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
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
                            <span>{{ ucfirst(__('PkgCompetences::critereEvaluation.ordre')) }}</span>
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
                        placeholder="{{ __('PkgCompetences::critereEvaluation.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('intitule')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="intitule"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_intitule"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_intitule" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::critereEvaluation.intitule')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_intitule"
                        name="intitule"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.intitule }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('intitule')"
                        :disabled="isLocked('intitule')"
                        x-model="form.intitule"
                        @input="markBulkField('intitule')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.intitule" x-text="errors.intitule?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgCompetences::critereEvaluation.bareme')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_bareme"
                        name="bareme"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.bareme }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('bareme')"
                        :disabled="isLocked('bareme')"
                        placeholder="{{ __('PkgCompetences::critereEvaluation.bareme') }}"
                        x-model="form.bareme"
                        @input="markBulkField('bareme')"
                    >

                    <p class="aui-error" x-show="errors.bareme" x-text="errors.bareme?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('phase_evaluation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('phase_evaluation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="phase_evaluation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_phase_evaluation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_phase_evaluation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_phase_evaluation_id"
                        name="phase_evaluation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.phase_evaluation_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('phase_evaluation_id') || isReadOnly('phase_evaluation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($phaseEvaluations ?? collect()) as $phaseEvaluation)
                            <option value="{{ $phaseEvaluation->id }}">
                                {{ $phaseEvaluation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.phase_evaluation_id" x-text="errors.phase_evaluation_id?.[0]"></p>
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



            </div>
        </form>
        </div>

        <div class="aui-modal-footer justify-between">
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
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['critereEvaluation-form']);
        }, $__env, $__env))();
    }
@endphp
