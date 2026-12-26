{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'historiqueRealisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'historiqueRealisationTache',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::historiqueRealisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::historiqueRealisationTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::historiqueRealisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'historiqueRealisationTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'changement' => '',
            'dateModification' => '',
            'realisation_tache_id' => '',
            'user_id' => '',
            'isFeedback' => false,
        ],
        'urls' => [
            'store' => route('historiqueRealisationTaches.store'),
            'update' => route('historiqueRealisationTaches.update', ['historiqueRealisationTache' => ':id']),
            'show' => route('historiqueRealisationTaches.show', ['historiqueRealisationTache' => ':id']),
            'bulkUpdate' => route('historiqueRealisationTaches.bulkUpdate'),
            'dataCalcul' => route('historiqueRealisationTaches.dataCalcul'),
        ],
    ];
@endphp

@section('historiqueRealisationTache-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationTache::historiqueRealisationTache.singular')"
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
                <div class="md:col-span-12" x-show="canEditField('changement')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="changement"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_changement"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_changement" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.changement')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_changement"
                        name="changement"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.changement }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('changement')"
                        :disabled="isLocked('changement')"
                        x-model="form.changement"
                        @input="markBulkField('changement')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.changement" x-text="errors.changement?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('dateModification')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="dateModification"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_dateModification"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_dateModification" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.dateModification')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_dateModification"
                        name="dateModification"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.dateModification }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('dateModification')"
                        :disabled="isLocked('dateModification')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.dateModification"
                        @input="markBulkField('dateModification')"
                    >

                    <p class="aui-error" x-show="errors.dateModification" x-text="errors.dateModification?.[0]"></p>
                </div>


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


                <div class="md:col-span-6" x-show="canEditField('user_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('user_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="user_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_user_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_user_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_user_id"
                        name="user_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.user_id }"
                        :disabled="isLocked('user_id') || isReadOnly('user_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($users ?? collect()) as $user)
                            <option value="{{ $user->id }}">
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('isFeedback')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="isFeedback"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_isFeedback"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_isFeedback" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.isFeedback')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_isFeedback" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_isFeedback"
                            name="isFeedback"
                            :disabled="isLocked('isFeedback') || isReadOnly('isFeedback')"
                            x-model="form.isFeedback"
                            @change="markBulkField('isFeedback')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.isFeedback ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.isFeedback" x-text="errors.isFeedback?.[0]"></p>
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
            unset($this->sections['historiqueRealisationTache-form']);
        }, $__env, $__env))();
    }
@endphp
