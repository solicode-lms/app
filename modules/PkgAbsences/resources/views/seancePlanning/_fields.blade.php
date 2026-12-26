{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'seancePlanning';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'seancePlanning',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'seancePlanning.seanceFormations',
                'foreignKey' => 'seance_planning_id',
                'tab' => 'seanceFormations',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAbsences::seancePlanning.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAbsences::seancePlanning.singular'),
        'bulkTitlePrefix' => __('PkgAbsences::seancePlanning.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'seancePlanning_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'emploi_temps_id' => '',
            'groupe_id' => '',
            'jour_semaine' => false,
            'code_seance' => '',
            'est_confirmee' => false,
            'remarque' => '',
        ],
        'urls' => [
            'store' => route('seancePlannings.store'),
            'update' => route('seancePlannings.update', ['seancePlanning' => ':id']),
            'show' => route('seancePlannings.show', ['seancePlanning' => ':id']),
            'bulkUpdate' => route('seancePlannings.bulkUpdate'),
            'dataCalcul' => route('seancePlannings.dataCalcul'),
        ],
    ];
@endphp

@section('seancePlanning-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAbsences::seancePlanning.singular')"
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
                <i class="fas fa-clock"></i>
                <span>{{ __('PkgAbsences::seancePlanning.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'seanceFormations'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'seanceFormations'">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>{{ __('PkgAbsences::seanceFormation.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('emploi_temps_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('emploi_temps_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="emploi_temps_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_emploi_temps_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_emploi_temps_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_emploi_temps_id"
                        name="emploi_temps_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.emploi_temps_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('emploi_temps_id') || isReadOnly('emploi_temps_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($emploiTemps ?? collect()) as $emploiTemp)
                            <option value="{{ $emploiTemp->id }}">
                                {{ $emploiTemp }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.emploi_temps_id" x-text="errors.emploi_temps_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('groupe_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('groupe_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="groupe_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_groupe_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_groupe_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_groupe_id"
                        name="groupe_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.groupe_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('groupe_id') || isReadOnly('groupe_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($groupes ?? collect()) as $groupe)
                            <option value="{{ $groupe->id }}">
                                {{ $groupe }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.groupe_id" x-text="errors.groupe_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('jour_semaine')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="jour_semaine"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_jour_semaine"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_jour_semaine" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seancePlanning.jour_semaine')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_jour_semaine" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_jour_semaine"
                            name="jour_semaine"
                            :disabled="isLocked('jour_semaine') || isReadOnly('jour_semaine')"
                            x-model="form.jour_semaine"
                            @change="markBulkField('jour_semaine')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.jour_semaine ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.jour_semaine" x-text="errors.jour_semaine?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('code_seance')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="code_seance"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_code_seance"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_code_seance" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seancePlanning.code_seance')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_code_seance"
                        name="code_seance"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.code_seance }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('code_seance')"
                        :disabled="isLocked('code_seance')"
                        placeholder="{{ __('PkgAbsences::seancePlanning.code_seance') }}"
                        x-model="form.code_seance"
                        @input="markBulkField('code_seance')"
                    >

                    <p class="aui-error" x-show="errors.code_seance" x-text="errors.code_seance?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('est_confirmee')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_confirmee"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_confirmee"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_est_confirmee" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seancePlanning.est_confirmee')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_confirmee" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_est_confirmee"
                            name="est_confirmee"
                            :disabled="isLocked('est_confirmee') || isReadOnly('est_confirmee')"
                            x-model="form.est_confirmee"
                            @change="markBulkField('est_confirmee')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.est_confirmee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.est_confirmee" x-text="errors.est_confirmee?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgAbsences::seancePlanning.remarque')) }}</span>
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
        <div x-show="mode === 'edit' && activeTab === 'seanceFormations'" x-cloak>
            @include('PkgAbsences::seanceFormation._index', [
                'isMany' => true,
                'channel' => 'seancePlanning.seanceFormations',
                'modalIdPrefix' => 'seancePlanning-seanceFormations',
                'includeModals' => false,
                'lockedFields' => ['seance_planning_id'],
                'seancePlannings' => $seancePlannings ?? collect(),
                'seanceFormationPermissions' => $seanceFormationPermissions ?? ($permissions ?? []),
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
            unset($this->sections['seancePlanning-form']);
        }, $__env, $__env))();
    }
@endphp
