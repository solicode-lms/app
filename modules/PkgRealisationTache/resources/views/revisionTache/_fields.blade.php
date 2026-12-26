{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'revisionTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'revisionTache',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::revisionTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::revisionTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::revisionTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'revisionTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'realisation_tache_id' => '',
            'tentative' => '',
            'date_demande' => '',
            'message_formateur' => '',
            'date_soumission' => '',
            'date_validation' => '',
            'est_valide' => false,
        ],
        'urls' => [
            'store' => route('revisionTaches.store'),
            'update' => route('revisionTaches.update', ['revisionTache' => ':id']),
            'show' => route('revisionTaches.show', ['revisionTache' => ':id']),
            'bulkUpdate' => route('revisionTaches.bulkUpdate'),
            'dataCalcul' => route('revisionTaches.dataCalcul'),
        ],
    ];
@endphp

@section('revisionTache-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationTache::revisionTache.singular')"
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
                            <span>{{ ucfirst(__('PkgRealisationTache::revisionTache.tentative')) }}</span>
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
                        placeholder="{{ __('PkgRealisationTache::revisionTache.tentative') }}"
                        x-model="form.tentative"
                        @input="markBulkField('tentative')"
                    >

                    <p class="aui-error" x-show="errors.tentative" x-text="errors.tentative?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_demande')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_demande"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_demande"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_demande" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::revisionTache.date_demande')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_demande"
                        name="date_demande"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_demande }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_demande')"
                        :disabled="isLocked('date_demande')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_demande"
                        @input="markBulkField('date_demande')"
                    >

                    <p class="aui-error" x-show="errors.date_demande" x-text="errors.date_demande?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('message_formateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="message_formateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_message_formateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_message_formateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::revisionTache.message_formateur')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_message_formateur"
                        name="message_formateur"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.message_formateur }"
                        :readonly="isReadOnly('message_formateur')"
                        :disabled="isLocked('message_formateur')"
                        x-model="form.message_formateur"
                        @input="markBulkField('message_formateur')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.message_formateur" x-text="errors.message_formateur?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_soumission')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_soumission"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_soumission"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_soumission" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::revisionTache.date_soumission')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_soumission"
                        name="date_soumission"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_soumission }"
                        :readonly="isReadOnly('date_soumission')"
                        :disabled="isLocked('date_soumission')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_soumission"
                        @input="markBulkField('date_soumission')"
                    >

                    <p class="aui-error" x-show="errors.date_soumission" x-text="errors.date_soumission?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_validation')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_validation"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_validation"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_validation" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::revisionTache.date_validation')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_validation"
                        name="date_validation"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_validation }"
                        :readonly="isReadOnly('date_validation')"
                        :disabled="isLocked('date_validation')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_validation"
                        @input="markBulkField('date_validation')"
                    >

                    <p class="aui-error" x-show="errors.date_validation" x-text="errors.date_validation?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgRealisationTache::revisionTache.est_valide')) }}</span>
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
            unset($this->sections['revisionTache-form']);
        }, $__env, $__env))();
    }
@endphp
