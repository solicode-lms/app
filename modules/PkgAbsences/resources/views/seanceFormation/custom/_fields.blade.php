@extends('PkgAbsences::seanceFormation._fields')

@php
    $channel = $channel ?? 'seanceFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $seancesTimingMap = collect(app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances())
        ->keyBy('id')
        ->map(static fn ($s) => [
            'debut' => $s['debut'] ?? '00:00',
            'fin' => $s['fin'] ?? '23:59',
        ])
        ->all();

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
            'date_seance' => date('Y-m-d'),
            'groupe_label' => '',
            'creneau_label' => '',
            'code_seance_calcule' => '',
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

            <div x-show="mode === 'create'"
                 x-cloak
                 class="aui-alert aui-alert-info text-xs">
                <i class="fas fa-calendar-check mt-0.5 shrink-0"></i>
                <span>{!! __('Sélectionnez la <strong>Séance planifiée</strong> : le <strong>Groupe</strong> et le <strong>Créneau horaire</strong> sont automatiquement déduits de celle-ci.') !!}</span>
            </div>

            <div x-show="mode === 'bulk'"
                 x-cloak
                 class="aui-alert aui-alert-info text-xs">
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
                        >
                        <label for="{{ $modalIdPrefix }}_seance_planning_id" class="aui-label mb-0">
                            <span>{{ __('Séance planifiée') }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_seance_planning_id"
                        name="seance_planning_id"
                        data-calcul="true"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.seance_planning_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('seance_planning_id') || isReadOnly('seance_planning_id')"
                    >
                        <option value="">{{ __('Sélectionnez une séance planifiée') }}</option>
                        @foreach(($seancePlannings ?? collect()) as $seancePlanning)
                            <option value="{{ $seancePlanning->id }}">{{ $seancePlanning }}</option>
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
                        >
                        <label for="{{ $modalIdPrefix }}_date_seance" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAbsences::seanceFormation.date_seance')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_seance"
                        name="date_seance"
                        type="date"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.date_seance }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('date_seance')"
                        :disabled="isLocked('date_seance')"
                        x-model="form.date_seance"
                        @input="markBulkField('date_seance')"
                    >
                    <p class="aui-error" x-show="errors.date_seance" x-text="errors.date_seance?.[0]"></p>
                </div>

                <div class="md:col-span-6" x-show="mode !== 'bulk'">
                    <label for="{{ $modalIdPrefix }}_groupe_label" class="aui-label">{{ __('Groupe') }}</label>
                    <input type="text"
                           id="{{ $modalIdPrefix }}_groupe_label"
                           name="groupe_label"
                           class="aui-input"
                           style="background-color: var(--aui-surface-subtle);"
                           readonly
                           x-model="form.groupe_label"
                           placeholder="{{ __('Rempli automatiquement selon la séance planifiée') }}">
                </div>

                <div class="md:col-span-6" x-show="mode !== 'bulk'">
                    <label for="{{ $modalIdPrefix }}_creneau_label" class="aui-label">{{ __('Créneau horaire') }}</label>
                    <input type="text"
                           id="{{ $modalIdPrefix }}_creneau_label"
                           name="creneau_label"
                           class="aui-input"
                           style="background-color: var(--aui-surface-subtle);"
                           readonly
                           x-model="form.creneau_label"
                           placeholder="{{ __('Rempli automatiquement selon la séance planifiée') }}">
                    <input type="hidden" id="{{ $modalIdPrefix }}_code_seance_calcule" name="code_seance_calcule" x-model="form.code_seance_calcule">
                </div>

                <div class="md:col-span-12" x-show="canEditField('remarque')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="remarque" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_remarque">
                        <label for="{{ $modalIdPrefix }}_remarque" class="aui-label mb-0">{{ ucfirst(__('PkgAbsences::seanceFormation.remarque')) }}</label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_remarque"
                        name="remarque"
                        rows="3"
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
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="est_cloturee" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_est_cloturee">
                        <label for="{{ $modalIdPrefix }}_est_cloturee" class="aui-label mb-0">{{ __('Séance clôturée') }}</label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_cloturee" class="aui-switch mt-1">
                        <input type="checkbox" class="aui-switch-input" id="{{ $modalIdPrefix }}_est_cloturee" name="est_cloturee" x-model="form.est_cloturee" @change="markBulkField('est_cloturee')">
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium" style="color: var(--aui-text-secondary);" x-text="form.est_cloturee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>
                </div>

                <div class="md:col-span-6" x-show="canEditField('forcer_confirmation_apprenant')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="forcer_confirmation_apprenant" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_forcer_confirmation_apprenant">
                        <label for="{{ $modalIdPrefix }}_forcer_confirmation_apprenant" class="aui-label mb-0">{{ __('Forcer la confirmation apprenant') }}</label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_forcer_confirmation_apprenant" class="aui-switch mt-1">
                        <input type="checkbox" class="aui-switch-input" id="{{ $modalIdPrefix }}_forcer_confirmation_apprenant" name="forcer_confirmation_apprenant" x-model="form.forcer_confirmation_apprenant" @change="markBulkField('forcer_confirmation_apprenant')">
                        <span class="aui-switch-track"></span>
                        <span class="text-xs" style="color: var(--aui-text-secondary);">{{ __('Envoyer la demande même si la séance est passée') }}</span>
                    </label>
                </div>

                <div class="md:col-span-12"
                     x-cloak
                     x-show="mode !== 'bulk' && !form.est_cloturee && !form.forcer_confirmation_apprenant && (() => {
                         const t = (@js($seancesTimingMap))[form.code_seance_calcule];
                         if (!form.date_seance || !t) return false;
                         const endAt = new Date(String(form.date_seance).slice(0, 10) + 'T' + t.fin + ':00');
                         return !isNaN(endAt.getTime()) && (new Date() > endAt);
                     })()">
                    <div class="aui-alert aui-alert-warning text-xs">
                        <i class="fas fa-exclamation-triangle mt-0.5 shrink-0"></i>
                        <span>{!! __('<strong>Séance déjà passée (n\'est plus en cours) :</strong> les apprenants ne recevront pas de demande pour confirmer leur présence, sauf si vous cochez <em>« Forcer la confirmation apprenant »</em>.') !!}</span>
                    </div>
                </div>
            </div>
        </form>
        </div>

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
@endsection
