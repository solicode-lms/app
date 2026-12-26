{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationQcm';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'realisationQcm',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'realisationQcm.reponseQcms',
                'foreignKey' => 'realisation_qcm_id',
                'tab' => 'reponseQcms',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgQcm::realisationQcm.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgQcm::realisationQcm.singular'),
        'bulkTitlePrefix' => __('PkgQcm::realisationQcm.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationQcm_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => ['date_debut'],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'affectation_qcm_projet_id' => '',
            'qcm_id' => '',
            'apprenant_id' => '',
            'etat_realisation_qcm_id' => '',
            'date_debut' => '',
            'date_fin' => '',
            'date_soumission' => '',
            'date_validation' => '',
            'note_obtenu' => '',
        ],
        'urls' => [
            'store' => route('realisationQcms.store'),
            'update' => route('realisationQcms.update', ['realisationQcm' => ':id']),
            'show' => route('realisationQcms.show', ['realisationQcm' => ':id']),
            'bulkUpdate' => route('realisationQcms.bulkUpdate'),
            'dataCalcul' => route('realisationQcms.dataCalcul'),
        ],
    ];
@endphp

@section('realisationQcm-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgQcm::realisationQcm.singular')"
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
                <i class="fas fa-flask"></i>
                <span>{{ __('PkgQcm::realisationQcm.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'reponseQcms'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'reponseQcms'">
                <i class="fas fa-check-double"></i>
                <span>{{ __('PkgQcm::reponseQcm.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('affectation_qcm_projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('affectation_qcm_projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="affectation_qcm_projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_affectation_qcm_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_affectation_qcm_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::affectationQcmProjet.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_affectation_qcm_projet_id"
                        name="affectation_qcm_projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.affectation_qcm_projet_id }"
                        :disabled="isLocked('affectation_qcm_projet_id') || isReadOnly('affectation_qcm_projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($affectationQcmProjets ?? collect()) as $affectationQcmProjet)
                            <option value="{{ $affectationQcmProjet->id }}">
                                {{ $affectationQcmProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.affectation_qcm_projet_id" x-text="errors.affectation_qcm_projet_id?.[0]"></p>
                </div>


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
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_qcm_id"
                        name="qcm_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.qcm_id }"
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


                <div class="md:col-span-6" x-show="canEditField('etat_realisation_qcm_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('etat_realisation_qcm_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_realisation_qcm_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_qcm_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_realisation_qcm_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::etatRealisationQcm.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_etat_realisation_qcm_id"
                        name="etat_realisation_qcm_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.etat_realisation_qcm_id }"
                        :disabled="isLocked('etat_realisation_qcm_id') || isReadOnly('etat_realisation_qcm_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($etatRealisationQcms ?? collect()) as $etatRealisationQcm)
                            <option value="{{ $etatRealisationQcm->id }}" data-color="{{ $etatRealisationQcm->sysColor?->hex }}">
                                {{ $etatRealisationQcm }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.etat_realisation_qcm_id" x-text="errors.etat_realisation_qcm_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgQcm::realisationQcm.date_debut')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_debut"
                        name="date_debut"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_debut }"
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
                            <span>{{ ucfirst(__('PkgQcm::realisationQcm.date_fin')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_fin"
                        name="date_fin"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_fin }"
                        :readonly="isReadOnly('date_fin')"
                        :disabled="isLocked('date_fin')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_fin"
                        @input="markBulkField('date_fin')"
                    >

                    <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgQcm::realisationQcm.date_soumission')) }}</span>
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
                            <span>{{ ucfirst(__('PkgQcm::realisationQcm.date_validation')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('note_obtenu')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="note_obtenu"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_note_obtenu"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_note_obtenu" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::realisationQcm.note_obtenu')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_note_obtenu"
                        name="note_obtenu"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.note_obtenu }"
                        :readonly="isReadOnly('note_obtenu')"
                        :disabled="isLocked('note_obtenu')"
                        placeholder="{{ __('PkgQcm::realisationQcm.note_obtenu') }}"
                        x-model="form.note_obtenu"
                        @input="markBulkField('note_obtenu')"
                    >

                    <p class="aui-error" x-show="errors.note_obtenu" x-text="errors.note_obtenu?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'reponseQcms'" x-cloak>
            @include('PkgQcm::reponseQcm._index', [
                'isMany' => true,
                'channel' => 'realisationQcm.reponseQcms',
                'modalIdPrefix' => 'realisationQcm-reponseQcms',
                'includeModals' => false,
                'lockedFields' => ['realisation_qcm_id'],
                'realisationQcms' => $realisationQcms ?? collect(),
                'questions' => $questions ?? collect(),
                'propositionReponses' => $propositionReponses ?? collect(),
                'realisationUaPrototypes' => $realisationUaPrototypes ?? collect(),
                'reponseQcmPermissions' => $reponseQcmPermissions ?? ($permissions ?? []),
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
            unset($this->sections['realisationQcm-form']);
        }, $__env, $__env))();
    }
@endphp
