{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'reponseQcm';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'reponseQcm',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgQcm::reponseQcm.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgQcm::reponseQcm.singular'),
        'bulkTitlePrefix' => __('PkgQcm::reponseQcm.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'reponseQcm_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'realisation_qcm_id' => '',
            'question_id' => '',
            'date_reponse' => '',
            'propositionReponses' => [],
            'realisationUaPrototypes' => [],
        ],
        'urls' => [
            'store' => route('reponseQcms.store'),
            'update' => route('reponseQcms.update', ['reponseQcm' => ':id']),
            'show' => route('reponseQcms.show', ['reponseQcm' => ':id']),
            'bulkUpdate' => route('reponseQcms.bulkUpdate'),
            'dataCalcul' => route('reponseQcms.dataCalcul'),
        ],
    ];
@endphp

@section('reponseQcm-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgQcm::reponseQcm.singular')"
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
                <div class="md:col-span-6" x-show="canEditField('realisation_qcm_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('realisation_qcm_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisation_qcm_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisation_qcm_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisation_qcm_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::realisationQcm.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_realisation_qcm_id"
                        name="realisation_qcm_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_qcm_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('realisation_qcm_id') || isReadOnly('realisation_qcm_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationQcms ?? collect()) as $realisationQcm)
                            <option value="{{ $realisationQcm->id }}">
                                {{ $realisationQcm }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.realisation_qcm_id" x-text="errors.realisation_qcm_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('question_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('question_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="question_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_question_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_question_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::question.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_question_id"
                        name="question_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.question_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('question_id') || isReadOnly('question_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($questions ?? collect()) as $question)
                            <option value="{{ $question->id }}">
                                {{ $question }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.question_id" x-text="errors.question_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_reponse')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_reponse"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_reponse"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_reponse" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::reponseQcm.date_reponse')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_reponse"
                        name="date_reponse"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_reponse }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_reponse')"
                        :disabled="isLocked('date_reponse')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_reponse"
                        @input="markBulkField('date_reponse')"
                    >

                    <p class="aui-error" x-show="errors.date_reponse" x-text="errors.date_reponse?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('propositionReponses')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="propositionReponses"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_propositionReponses"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_propositionReponses" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::propositionReponse.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_propositionReponses"
                        name="propositionReponses[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.propositionReponses }"
                        :disabled="isLocked('propositionReponses') || isReadOnly('propositionReponses')"
                        multiple="multiple"
                    >
                        @foreach(($propositionReponses ?? collect()) as $propositionReponse)
                            <option value="{{ $propositionReponse->id }}">
                                {{ $propositionReponse }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.propositionReponses" x-text="errors.propositionReponses?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('realisationUaPrototypes')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisationUaPrototypes"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisationUaPrototypes"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisationUaPrototypes" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationUaPrototype.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_realisationUaPrototypes"
                        name="realisationUaPrototypes[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisationUaPrototypes }"
                        :disabled="isLocked('realisationUaPrototypes') || isReadOnly('realisationUaPrototypes')"
                        multiple="multiple"
                    >
                        @foreach(($realisationUaPrototypes ?? collect()) as $realisationUaPrototype)
                            <option value="{{ $realisationUaPrototype->id }}">
                                {{ $realisationUaPrototype }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.realisationUaPrototypes" x-text="errors.realisationUaPrototypes?.[0]"></p>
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
            unset($this->sections['reponseQcm-form']);
        }, $__env, $__env))();
    }
@endphp
