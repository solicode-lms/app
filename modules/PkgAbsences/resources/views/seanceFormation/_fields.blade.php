{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'seanceFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'seanceFormation',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'seanceFormation.presences',
                'foreignKey' => 'seance_formation_id',
                'tab' => 'presences',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAbsences::seanceFormation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAbsences::seanceFormation.singular'),
        'bulkTitlePrefix' => __('PkgAbsences::seanceFormation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'seanceFormation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'seance_planning_id' => '',
            'date_seance' => '',
            'remarque' => '',
            'est_cloturee' => false,
            'forcer_confirmation_apprenant' => false,
            'est_creee_automatiquement' => false,
        ],
        'urls' => [
            'store' => route('seanceFormations.store'),
            'update' => route('seanceFormations.update', ['seanceFormation' => ':id']),
            'show' => route('seanceFormations.show', ['seanceFormation' => ':id']),
            'bulkUpdate' => route('seanceFormations.bulkUpdate'),
            'dataCalcul' => route('seanceFormations.dataCalcul'),
        ],
    ];
@endphp

@section('seanceFormation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAbsences::seanceFormation.singular')"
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
                <i class="fas fa-chalkboard-teacher"></i>
                <span>{{ __('PkgAbsences::seanceFormation.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'presences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'presences'">
                <i class="fas fa-user-check"></i>
                <span>{{ __('PkgAbsences::presence.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('seance_planning_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('seance_planning_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="seance_planning_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_seance_planning_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_seance_planning_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seancePlanning.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_seance_planning_id"
                        name="seance_planning_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.seance_planning_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('seance_planning_id') || isReadOnly('seance_planning_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($seancePlannings ?? collect()) as $seancePlanning)
                            <option value="{{ $seancePlanning->id }}">
                                {{ $seancePlanning }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.seance_planning_id" x-text="errors.seance_planning_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_seance')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_seance"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_seance"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_seance" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seanceFormation.date_seance')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_seance"
                        name="date_seance"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_seance }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_seance')"
                        :disabled="isLocked('date_seance')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_seance"
                        @input="markBulkField('date_seance')"
                    >

                    <p class="aui-error" x-show="errors.date_seance" x-text="errors.date_seance?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgAbsences::seanceFormation.remarque')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('est_cloturee')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_cloturee"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_cloturee"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_est_cloturee" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seanceFormation.est_cloturee')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_cloturee" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_est_cloturee"
                            name="est_cloturee"
                            :disabled="isLocked('est_cloturee') || isReadOnly('est_cloturee')"
                            x-model="form.est_cloturee"
                            @change="markBulkField('est_cloturee')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.est_cloturee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.est_cloturee" x-text="errors.est_cloturee?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('forcer_confirmation_apprenant')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="forcer_confirmation_apprenant"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_forcer_confirmation_apprenant"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_forcer_confirmation_apprenant" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seanceFormation.forcer_confirmation_apprenant')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_forcer_confirmation_apprenant" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_forcer_confirmation_apprenant"
                            name="forcer_confirmation_apprenant"
                            :disabled="isLocked('forcer_confirmation_apprenant') || isReadOnly('forcer_confirmation_apprenant')"
                            x-model="form.forcer_confirmation_apprenant"
                            @change="markBulkField('forcer_confirmation_apprenant')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.forcer_confirmation_apprenant ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.forcer_confirmation_apprenant" x-text="errors.forcer_confirmation_apprenant?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('est_creee_automatiquement')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_creee_automatiquement"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_creee_automatiquement"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_est_creee_automatiquement" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seanceFormation.est_creee_automatiquement')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_creee_automatiquement" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_est_creee_automatiquement"
                            name="est_creee_automatiquement"
                            :disabled="isLocked('est_creee_automatiquement') || isReadOnly('est_creee_automatiquement')"
                            x-model="form.est_creee_automatiquement"
                            @change="markBulkField('est_creee_automatiquement')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.est_creee_automatiquement ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.est_creee_automatiquement" x-text="errors.est_creee_automatiquement?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'presences'" x-cloak>
            @include('PkgAbsences::presence._index', [
                'isMany' => true,
                'channel' => 'seanceFormation.presences',
                'modalIdPrefix' => 'seanceFormation-presences',
                'includeModals' => false,
                'lockedFields' => ['seance_formation_id'],
                'seanceFormations' => $seanceFormations ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'presencePermissions' => $presencePermissions ?? ($permissions ?? []),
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
            unset($this->sections['seanceFormation-form']);
        }, $__env, $__env))();
    }
@endphp
