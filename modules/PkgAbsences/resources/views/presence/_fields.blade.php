{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'presence';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'presence',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'presence.presenceTacheAbsences',
                'foreignKey' => 'presence_id',
                'tab' => 'presenceTacheAbsences',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAbsences::presence.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAbsences::presence.singular'),
        'bulkTitlePrefix' => __('PkgAbsences::presence.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'presence_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'seance_formation_id' => '',
            'apprenant_id' => '',
            'confirme_apprenant_at' => '',
            'est_present' => false,
            'remarque' => '',
        ],
        'urls' => [
            'store' => route('presences.store'),
            'update' => route('presences.update', ['presence' => ':id']),
            'show' => route('presences.show', ['presence' => ':id']),
            'bulkUpdate' => route('presences.bulkUpdate'),
            'dataCalcul' => route('presences.dataCalcul'),
        ],
    ];
@endphp

@section('presence-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAbsences::presence.singular')"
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
                <i class="fas fa-user-check"></i>
                <span>{{ __('PkgAbsences::presence.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'presenceTacheAbsences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'presenceTacheAbsences'">
                <i class="fas fa-table"></i>
                <span>{{ __('PkgAbsences::presenceTacheAbsence.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('seance_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('seance_formation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="seance_formation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_seance_formation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_seance_formation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seanceFormation.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_seance_formation_id"
                        name="seance_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.seance_formation_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('seance_formation_id') || isReadOnly('seance_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($seanceFormations ?? collect()) as $seanceFormation)
                            <option value="{{ $seanceFormation->id }}">
                                {{ $seanceFormation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.seance_formation_id" x-text="errors.seance_formation_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('apprenant_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('apprenant_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="apprenant_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_apprenant_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_apprenant_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_apprenant_id"
                        name="apprenant_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.apprenant_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('apprenant_id') || isReadOnly('apprenant_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($apprenants ?? collect()) as $apprenant)
                            <option value="{{ $apprenant->id }}">
                                {{ $apprenant }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.apprenant_id" x-text="errors.apprenant_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('confirme_apprenant_at')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="confirme_apprenant_at"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_confirme_apprenant_at"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_confirme_apprenant_at" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::presence.confirme_apprenant_at')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_confirme_apprenant_at"
                        name="confirme_apprenant_at"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.confirme_apprenant_at }"
                        :readonly="isReadOnly('confirme_apprenant_at')"
                        :disabled="isLocked('confirme_apprenant_at')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.confirme_apprenant_at"
                        @input="markBulkField('confirme_apprenant_at')"
                    >

                    <p class="aui-error" x-show="errors.confirme_apprenant_at" x-text="errors.confirme_apprenant_at?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('est_present')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_present"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_present"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_est_present" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::presence.est_present')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_present" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_est_present"
                            name="est_present"
                            :disabled="isLocked('est_present') || isReadOnly('est_present')"
                            x-model="form.est_present"
                            @change="markBulkField('est_present')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.est_present ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.est_present" x-text="errors.est_present?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('remarque')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarque"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarque"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarque" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::presence.remarque')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_remarque"
                        name="remarque"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.remarque }"
                        :readonly="isReadOnly('remarque')"
                        :disabled="isLocked('remarque')"
                        x-model="form.remarque"
                        @input="markBulkField('remarque')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.remarque" x-text="errors.remarque?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'presenceTacheAbsences'" x-cloak>
            @include('PkgAbsences::presenceTacheAbsence._index', [
                'isMany' => true,
                'channel' => 'presence.presenceTacheAbsences',
                'modalIdPrefix' => 'presence-presenceTacheAbsences',
                'includeModals' => false,
                'lockedFields' => ['presence_id'],
                'presences' => $presences ?? collect(),
                'realisationTaches' => $realisationTaches ?? collect(),
                'ancienEtatRealisationTaches' => $ancienEtatRealisationTaches ?? collect(),
                'presenceTacheAbsencePermissions' => $presenceTacheAbsencePermissions ?? ($permissions ?? []),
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
            unset($this->sections['presence-form']);
        }, $__env, $__env))();
    }
@endphp
