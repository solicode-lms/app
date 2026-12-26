{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'evaluationRealisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'evaluationRealisationTache',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgEvaluateurs::evaluationRealisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgEvaluateurs::evaluationRealisationTache.singular'),
        'bulkTitlePrefix' => __('PkgEvaluateurs::evaluationRealisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'evaluationRealisationTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'realisation_tache_id' => '',
            'evaluateur_id' => '',
            'note' => '',
            'message' => '',
            'evaluation_realisation_projet_id' => '',
        ],
        'urls' => [
            'store' => route('evaluationRealisationTaches.store'),
            'update' => route('evaluationRealisationTaches.update', ['evaluationRealisationTache' => ':id']),
            'show' => route('evaluationRealisationTaches.show', ['evaluationRealisationTache' => ':id']),
            'bulkUpdate' => route('evaluationRealisationTaches.bulkUpdate'),
            'dataCalcul' => route('evaluationRealisationTaches.dataCalcul'),
        ],
    ];
@endphp

@section('evaluationRealisationTache-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgEvaluateurs::evaluationRealisationTache.singular')"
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
                <div class="md:col-span-6" x-show="canEditField('realisation_tache_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('realisation_tache_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisation_tache_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisation_tache_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisation_tache_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_realisation_tache_id"
                        name="realisation_tache_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_tache_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('realisation_tache_id') || isReadOnly('realisation_tache_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationTaches ?? collect()) as $realisationTache)
                            <option value="{{ $realisationTache->id }}">
                                {{ $realisationTache }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.realisation_tache_id" x-text="errors.realisation_tache_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationTache.note')) }}</span>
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
                        placeholder="{{ __('PkgEvaluateurs::evaluationRealisationTache.note') }}"
                        x-model="form.note"
                        @input="markBulkField('note')"
                    >

                    <p class="aui-error" x-show="errors.note" x-text="errors.note?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('message')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="message"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_message"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_message" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationTache.message')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_message"
                        name="message"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.message }"
                        :readonly="isReadOnly('message')"
                        :disabled="isLocked('message')"
                        x-model="form.message"
                        @input="markBulkField('message')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.message" x-text="errors.message?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('evaluation_realisation_projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('evaluation_realisation_projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="evaluation_realisation_projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_evaluation_realisation_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_evaluation_realisation_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationProjet.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_evaluation_realisation_projet_id"
                        name="evaluation_realisation_projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.evaluation_realisation_projet_id }"
                        :disabled="isLocked('evaluation_realisation_projet_id') || isReadOnly('evaluation_realisation_projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($evaluationRealisationProjets ?? collect()) as $evaluationRealisationProjet)
                            <option value="{{ $evaluationRealisationProjet->id }}">
                                {{ $evaluationRealisationProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.evaluation_realisation_projet_id" x-text="errors.evaluation_realisation_projet_id?.[0]"></p>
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
            unset($this->sections['evaluationRealisationTache-form']);
        }, $__env, $__env))();
    }
@endphp
