{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'propositionReponse';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'propositionReponse',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgQcm::propositionReponse.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgQcm::propositionReponse.singular'),
        'bulkTitlePrefix' => __('PkgQcm::propositionReponse.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'propositionReponse_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'libelle' => '',
            'is_correcte' => false,
            'question_id' => '',
        ],
        'urls' => [
            'store' => route('propositionReponses.store'),
            'update' => route('propositionReponses.update', ['propositionReponse' => ':id']),
            'show' => route('propositionReponses.show', ['propositionReponse' => ':id']),
            'bulkUpdate' => route('propositionReponses.bulkUpdate'),
            'dataCalcul' => route('propositionReponses.dataCalcul'),
        ],
    ];
@endphp

@section('propositionReponse-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgQcm::propositionReponse.singular')"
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
                <div class="md:col-span-12" x-show="canEditField('libelle')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="libelle"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_libelle"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_libelle" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::propositionReponse.libelle')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_libelle"
                        name="libelle"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.libelle }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('libelle')"
                        :disabled="isLocked('libelle')"
                        x-model="form.libelle"
                        @input="markBulkField('libelle')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.libelle" x-text="errors.libelle?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_correcte')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_correcte"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_correcte"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_correcte" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::propositionReponse.is_correcte')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_correcte" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_correcte"
                            name="is_correcte"
                            :disabled="isLocked('is_correcte') || isReadOnly('is_correcte')"
                            x-model="form.is_correcte"
                            @change="markBulkField('is_correcte')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_correcte ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_correcte" x-text="errors.is_correcte?.[0]"></p>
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
            unset($this->sections['propositionReponse-form']);
        }, $__env, $__env))();
    }
@endphp
