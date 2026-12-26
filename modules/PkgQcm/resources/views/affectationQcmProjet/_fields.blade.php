{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'affectationQcmProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'affectationQcmProjet',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'affectationQcmProjet.realisationQcms',
                'foreignKey' => 'affectation_qcm_projet_id',
                'tab' => 'realisationQcms',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgQcm::affectationQcmProjet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgQcm::affectationQcmProjet.singular'),
        'bulkTitlePrefix' => __('PkgQcm::affectationQcmProjet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'affectationQcmProjet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'qcm_id' => '',
            'affectation_projet_id' => '',
            'date_affectation' => '',
            'saise_automatique_note_qcm' => false,
        ],
        'urls' => [
            'store' => route('affectationQcmProjets.store'),
            'update' => route('affectationQcmProjets.update', ['affectationQcmProjet' => ':id']),
            'show' => route('affectationQcmProjets.show', ['affectationQcmProjet' => ':id']),
            'bulkUpdate' => route('affectationQcmProjets.bulkUpdate'),
            'dataCalcul' => route('affectationQcmProjets.dataCalcul'),
        ],
    ];
@endphp

@section('affectationQcmProjet-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgQcm::affectationQcmProjet.singular')"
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
                <i class="fas fa-link"></i>
                <span>{{ __('PkgQcm::affectationQcmProjet.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationQcms'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationQcms'">
                <i class="fas fa-flask"></i>
                <span>{{ __('PkgQcm::realisationQcm.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('qcm_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('qcm_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="qcm_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_qcm_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_qcm_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::qcm.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_qcm_id"
                        name="qcm_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.qcm_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('qcm_id') || isReadOnly('qcm_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($qcms ?? collect()) as $qcm)
                            <option value="{{ $qcm->id }}">
                                {{ $qcm }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.qcm_id" x-text="errors.qcm_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('affectation_projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('affectation_projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="affectation_projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_affectation_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_affectation_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_affectation_projet_id"
                        name="affectation_projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.affectation_projet_id }"
                        :required="mode !== 'bulk'"
                        data-scope-edit-source-field="qcm_id"
                        data-scope-edit-api-url="{{ \Illuminate\Support\Facades\Route::has('affectationProjets.getData') ? route('affectationProjets.getData') : '' }}"
                        data-scope-edit-filter="qcm_id"
                        :disabled="isLocked('affectation_projet_id') || isReadOnly('affectation_projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($affectationProjets ?? collect()) as $affectationProjet)
                            <option value="{{ $affectationProjet->id }}">
                                {{ $affectationProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.affectation_projet_id" x-text="errors.affectation_projet_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_affectation')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_affectation"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_affectation"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_affectation" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::affectationQcmProjet.date_affectation')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_affectation"
                        name="date_affectation"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_affectation }"
                        :readonly="isReadOnly('date_affectation')"
                        :disabled="isLocked('date_affectation')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_affectation"
                        @input="markBulkField('date_affectation')"
                    >

                    <p class="aui-error" x-show="errors.date_affectation" x-text="errors.date_affectation?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('saise_automatique_note_qcm')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="saise_automatique_note_qcm"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_saise_automatique_note_qcm"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_saise_automatique_note_qcm" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::affectationQcmProjet.saise_automatique_note_qcm')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_saise_automatique_note_qcm" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_saise_automatique_note_qcm"
                            name="saise_automatique_note_qcm"
                            :disabled="isLocked('saise_automatique_note_qcm') || isReadOnly('saise_automatique_note_qcm')"
                            x-model="form.saise_automatique_note_qcm"
                            @change="markBulkField('saise_automatique_note_qcm')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.saise_automatique_note_qcm ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.saise_automatique_note_qcm" x-text="errors.saise_automatique_note_qcm?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationQcms'" x-cloak>
            @include('PkgQcm::realisationQcm._index', [
                'isMany' => true,
                'channel' => 'affectationQcmProjet.realisationQcms',
                'modalIdPrefix' => 'affectationQcmProjet-realisationQcms',
                'includeModals' => false,
                'lockedFields' => ['affectation_qcm_projet_id'],
                'affectationQcmProjets' => $affectationQcmProjets ?? collect(),
                'qcms' => $qcms ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatRealisationQcms' => $etatRealisationQcms ?? collect(),
                'realisationQcmPermissions' => $realisationQcmPermissions ?? ($permissions ?? []),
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
            unset($this->sections['affectationQcmProjet-form']);
        }, $__env, $__env))();
    }
@endphp
