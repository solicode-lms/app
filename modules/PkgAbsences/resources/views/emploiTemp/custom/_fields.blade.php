@extends('PkgAbsences::emploiTemp._fields')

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
            'est_actif' => true,
            'gestion_automatique_absence' => true,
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
                 class="aui-alert aui-alert-danger text-xs">
                <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
                <span x-text="generalError"></span>
            </div>

            <div x-show="mode === 'create'"
                 x-cloak
                 class="aui-alert aui-alert-info text-xs">
                <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                <span>{!! __("La date de fin est fixée par défaut au <strong>31/07</strong>. Si cet emploi est activé, l'ancien emploi du temps actif est automatiquement clôturé sans générer de créneaux inutiles.") !!}</span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="titre" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input id="{{ $modalIdPrefix }}_titre" name="titre" type="text" class="aui-input" :required="mode !== 'bulk'" x-model="form.titre" @input="markBulkField('titre')">
                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>

                <div class="md:col-span-3" x-show="canEditField('date_debut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="date_debut" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_date_debut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.date_debut')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input id="{{ $modalIdPrefix }}_date_debut" name="date_debut" type="date" class="aui-input" :required="mode !== 'bulk'" x-model="form.date_debut" @input="markBulkField('date_debut')">
                    <p class="aui-error" x-show="errors.date_debut" x-text="errors.date_debut?.[0]"></p>
                </div>

                <div class="md:col-span-3" x-show="canEditField('date_fin')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="date_fin" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_date_fin" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.date_fin')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input id="{{ $modalIdPrefix }}_date_fin" name="date_fin" type="date" class="aui-input" :required="mode !== 'bulk'" x-model="form.date_fin" @input="markBulkField('date_fin')">
                    <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
                </div>

                <div class="md:col-span-6" x-show="canEditField('formateur_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk' && !isLocked('formateur_id')" x-cloak type="checkbox" class="aui-checkbox" value="formateur_id" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_formateur_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::formateur.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select id="{{ $modalIdPrefix }}_formateur_id" name="formateur_id" class="aui-select select2" :required="mode !== 'bulk'" :disabled="isLocked('formateur_id') || isReadOnly('formateur_id')">
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($formateurs ?? collect()) as $formateur)
                            <option value="{{ $formateur->id }}">{{ $formateur }}</option>
                        @endforeach
                    </select>
                    <p class="aui-error" x-show="errors.formateur_id" x-text="errors.formateur_id?.[0]"></p>
                </div>

                <div class="md:col-span-6" x-show="canEditField('annee_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk' && !isLocked('annee_formation_id')" x-cloak type="checkbox" class="aui-checkbox" value="annee_formation_id" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_annee_formation_id" class="aui-label mb-0">{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</label>
                    </div>
                    <select id="{{ $modalIdPrefix }}_annee_formation_id" name="annee_formation_id" class="aui-select select2" :disabled="isLocked('annee_formation_id') || isReadOnly('annee_formation_id')">
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($anneeFormations ?? collect()) as $anneeFormation)
                            <option value="{{ $anneeFormation->id }}">{{ $anneeFormation }}</option>
                        @endforeach
                    </select>
                    <p class="aui-error" x-show="errors.annee_formation_id" x-text="errors.annee_formation_id?.[0]"></p>
                </div>

                <div class="md:col-span-12" x-show="canEditField('remarque')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="remarque" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_remarque" class="aui-label mb-0">{{ ucfirst(__('PkgAbsences::emploiTemp.remarque')) }}</label>
                    </div>
                    <textarea id="{{ $modalIdPrefix }}_remarque" name="remarque" rows="3" class="aui-textarea richText" x-model="form.remarque" @input="markBulkField('remarque')"></textarea>
                    <p class="aui-error" x-show="errors.remarque" x-text="errors.remarque?.[0]"></p>
                </div>

                <div class="md:col-span-6" x-show="canEditField('est_actif')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="est_actif" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_est_actif" class="aui-label mb-0">{{ ucfirst(__('PkgAbsences::emploiTemp.est_actif')) }}</label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_actif" class="aui-switch mt-1">
                        <input type="checkbox" class="aui-switch-input" id="{{ $modalIdPrefix }}_est_actif" name="est_actif" x-model="form.est_actif" @change="markBulkField('est_actif')">
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium" style="color: var(--aui-text-secondary);" x-text="form.est_actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>
                    <p class="aui-error" x-show="errors.est_actif" x-text="errors.est_actif?.[0]"></p>
                </div>

                <div class="md:col-span-6" x-show="canEditField('gestion_automatique_absence')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="gestion_automatique_absence" x-model="bulkFields">
                        <label for="{{ $modalIdPrefix }}_gestion_automatique_absence" class="aui-label mb-0">{{ __('Gestion automatique des absences') }}</label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_gestion_automatique_absence" class="aui-switch mt-1">
                        <input type="checkbox" class="aui-switch-input" id="{{ $modalIdPrefix }}_gestion_automatique_absence" name="gestion_automatique_absence" x-model="form.gestion_automatique_absence" @change="markBulkField('gestion_automatique_absence')">
                        <span class="aui-switch-track"></span>
                        <span class="text-xs" style="color: var(--aui-text-secondary);">{{ __('Créer automatiquement les séances et clôturer à expiration') }}</span>
                    </label>
                    <p class="aui-error" x-show="errors.gestion_automatique_absence" x-text="errors.gestion_automatique_absence?.[0]"></p>
                </div>
            </div>
        </form>
        </div>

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
@endsection
