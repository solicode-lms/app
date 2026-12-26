{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'liveCoding';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'liveCoding',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::liveCoding.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::liveCoding.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::liveCoding.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'liveCoding_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'realisation_tache_id' => '',
            'tentative' => '',
            'est_valide' => false,
            'date_passage' => '',
            'commentaire' => '',
        ],
        'urls' => [
            'store' => route('liveCodings.store'),
            'update' => route('liveCodings.update', ['liveCoding' => ':id']),
            'show' => route('liveCodings.show', ['liveCoding' => ':id']),
            'bulkUpdate' => route('liveCodings.bulkUpdate'),
            'dataCalcul' => route('liveCodings.dataCalcul'),
        ],
    ];
@endphp

@section('liveCoding-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationTache::liveCoding.singular')"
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


                <div class="md:col-span-6" x-show="canEditField('tentative')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="tentative"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_tentative"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_tentative" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::liveCoding.tentative')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_tentative"
                        name="tentative"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.tentative }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('tentative')"
                        :disabled="isLocked('tentative')"
                        placeholder="{{ __('PkgRealisationTache::liveCoding.tentative') }}"
                        x-model="form.tentative"
                        @input="markBulkField('tentative')"
                    >

                    <p class="aui-error" x-show="errors.tentative" x-text="errors.tentative?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('est_valide')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_valide"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_valide"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_est_valide" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::liveCoding.est_valide')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_valide" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_est_valide"
                            name="est_valide"
                            :disabled="isLocked('est_valide') || isReadOnly('est_valide')"
                            x-model="form.est_valide"
                            @change="markBulkField('est_valide')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.est_valide ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.est_valide" x-text="errors.est_valide?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_passage')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_passage"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_passage"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_passage" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::liveCoding.date_passage')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_passage"
                        name="date_passage"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_passage }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_passage')"
                        :disabled="isLocked('date_passage')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_passage"
                        @input="markBulkField('date_passage')"
                    >

                    <p class="aui-error" x-show="errors.date_passage" x-text="errors.date_passage?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('commentaire')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="commentaire"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_commentaire"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_commentaire" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::liveCoding.commentaire')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_commentaire"
                        name="commentaire"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.commentaire }"
                        :readonly="isReadOnly('commentaire')"
                        :disabled="isLocked('commentaire')"
                        x-model="form.commentaire"
                        @input="markBulkField('commentaire')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.commentaire" x-text="errors.commentaire?.[0]"></p>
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
            unset($this->sections['liveCoding-form']);
        }, $__env, $__env))();
    }
@endphp
