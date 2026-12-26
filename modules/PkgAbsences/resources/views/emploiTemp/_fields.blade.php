{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'emploiTemp';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'emploiTemp',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'emploiTemp.seancePlannings',
                'foreignKey' => 'emploi_temps_id',
                'tab' => 'seancePlannings',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAbsences::emploiTemp.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAbsences::emploiTemp.singular'),
        'bulkTitlePrefix' => __('PkgAbsences::emploiTemp.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'emploiTemp_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'titre' => '',
            'date_debut' => '',
            'date_fin' => '',
            'formateur_id' => '',
            'annee_formation_id' => '',
            'remarque' => '',
            'est_actif' => false,
            'gestion_automatique_absence' => false,
        ],
        'urls' => [
            'store' => route('emploiTemps.store'),
            'update' => route('emploiTemps.update', ['emploiTemp' => ':id']),
            'show' => route('emploiTemps.show', ['emploiTemp' => ':id']),
            'bulkUpdate' => route('emploiTemps.bulkUpdate'),
            'dataCalcul' => route('emploiTemps.dataCalcul'),
        ],
    ];
@endphp

@section('emploiTemp-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAbsences::emploiTemp.singular')"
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
                <i class="fas fa-calendar-alt"></i>
                <span>{{ __('PkgAbsences::emploiTemp.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'seancePlannings'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'seancePlannings'">
                <i class="fas fa-clock"></i>
                <span>{{ __('PkgAbsences::seancePlanning.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre')"
                        :disabled="isLocked('titre')"
                        placeholder="{{ __('PkgAbsences::emploiTemp.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_debut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_debut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_debut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_debut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.date_debut')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_debut"
                        name="date_debut"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_debut }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_debut')"
                        :disabled="isLocked('date_debut')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_debut"
                        @input="markBulkField('date_debut')"
                    >

                    <p class="aui-error" x-show="errors.date_debut" x-text="errors.date_debut?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_fin')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_fin"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_fin"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_fin" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.date_fin')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_fin"
                        name="date_fin"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_fin }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_fin')"
                        :disabled="isLocked('date_fin')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_fin"
                        @input="markBulkField('date_fin')"
                    >

                    <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('formateur_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('formateur_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="formateur_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_formateur_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_formateur_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::formateur.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_formateur_id"
                        name="formateur_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.formateur_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('formateur_id') || isReadOnly('formateur_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($formateurs ?? collect()) as $formateur)
                            <option value="{{ $formateur->id }}">
                                {{ $formateur }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.formateur_id" x-text="errors.formateur_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('annee_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('annee_formation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="annee_formation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_annee_formation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_annee_formation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_annee_formation_id"
                        name="annee_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.annee_formation_id }"
                        :disabled="isLocked('annee_formation_id') || isReadOnly('annee_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($anneeFormations ?? collect()) as $anneeFormation)
                            <option value="{{ $anneeFormation->id }}">
                                {{ $anneeFormation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.annee_formation_id" x-text="errors.annee_formation_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.remarque')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('est_actif')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_actif"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_actif"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_est_actif" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.est_actif')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_actif" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_est_actif"
                            name="est_actif"
                            :disabled="isLocked('est_actif') || isReadOnly('est_actif')"
                            x-model="form.est_actif"
                            @change="markBulkField('est_actif')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.est_actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.est_actif" x-text="errors.est_actif?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('gestion_automatique_absence')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="gestion_automatique_absence"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_gestion_automatique_absence"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_gestion_automatique_absence" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.gestion_automatique_absence')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_gestion_automatique_absence" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_gestion_automatique_absence"
                            name="gestion_automatique_absence"
                            :disabled="isLocked('gestion_automatique_absence') || isReadOnly('gestion_automatique_absence')"
                            x-model="form.gestion_automatique_absence"
                            @change="markBulkField('gestion_automatique_absence')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.gestion_automatique_absence ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.gestion_automatique_absence" x-text="errors.gestion_automatique_absence?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'seancePlannings'" x-cloak>
            @include('PkgAbsences::seancePlanning._index', [
                'isMany' => true,
                'channel' => 'emploiTemp.seancePlannings',
                'modalIdPrefix' => 'emploiTemp-seancePlannings',
                'includeModals' => false,
                'lockedFields' => ['emploi_temps_id'],
                'emploiTemps' => $emploiTemps ?? collect(),
                'groupes' => $groupes ?? collect(),
                'seancePlanningPermissions' => $seancePlanningPermissions ?? ($permissions ?? []),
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
            unset($this->sections['emploiTemp-form']);
        }, $__env, $__env))();
    }
@endphp
