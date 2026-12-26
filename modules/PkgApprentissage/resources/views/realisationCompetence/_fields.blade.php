{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationCompetence';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'realisationCompetence',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'realisationCompetence.realisationMicroCompetences',
                'foreignKey' => 'realisation_competence_id',
                'tab' => 'realisationMicroCompetences',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationCompetence.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprentissage::realisationCompetence.singular'),
        'bulkTitlePrefix' => __('PkgApprentissage::realisationCompetence.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationCompetence_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'competence_id' => '',
            'realisation_module_id' => '',
            'apprenant_id' => '',
            'progression_cache' => '',
            'note_cache' => '',
            'etat_realisation_competence_id' => '',
            'bareme_cache' => '',
            'bareme_non_evalue_cache' => '',
            'dernier_update' => '',
            'commentaire_formateur' => '',
            'date_debut' => '',
            'date_fin' => '',
            'progression_ideal_cache' => '',
            'taux_rythme_cache' => '',
            'pourcentage_non_valide_cache' => '',
        ],
        'urls' => [
            'store' => route('realisationCompetences.store'),
            'update' => route('realisationCompetences.update', ['realisationCompetence' => ':id']),
            'show' => route('realisationCompetences.show', ['realisationCompetence' => ':id']),
            'bulkUpdate' => route('realisationCompetences.bulkUpdate'),
            'dataCalcul' => route('realisationCompetences.dataCalcul'),
        ],
    ];
@endphp

@section('realisationCompetence-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationCompetence.singular')"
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
                <i class="fas fa-award"></i>
                <span>{{ __('PkgApprentissage::realisationCompetence.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationMicroCompetences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationMicroCompetences'">
                <i class="fas fa-certificate"></i>
                <span>{{ __('PkgApprentissage::realisationMicroCompetence.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('competence_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('competence_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="competence_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_competence_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_competence_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::competence.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_competence_id"
                        name="competence_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.competence_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('competence_id') || isReadOnly('competence_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($competences ?? collect()) as $competence)
                            <option value="{{ $competence->id }}">
                                {{ $competence }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.competence_id" x-text="errors.competence_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('realisation_module_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('realisation_module_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisation_module_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisation_module_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisation_module_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationModule.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_realisation_module_id"
                        name="realisation_module_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_module_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('realisation_module_id') || isReadOnly('realisation_module_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationModules ?? collect()) as $realisationModule)
                            <option value="{{ $realisationModule->id }}">
                                {{ $realisationModule }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.realisation_module_id" x-text="errors.realisation_module_id?.[0]"></p>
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


                <div class="md:col-span-6" x-show="canEditField('progression_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="progression_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_progression_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_progression_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.progression_cache')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_progression_cache"
                        name="progression_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.progression_cache }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('progression_cache')"
                        :disabled="isLocked('progression_cache')"
                        placeholder="{{ __('PkgApprentissage::realisationCompetence.progression_cache') }}"
                        x-model="form.progression_cache"
                        @input="markBulkField('progression_cache')"
                    >

                    <p class="aui-error" x-show="errors.progression_cache" x-text="errors.progression_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('note_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="note_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_note_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_note_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.note_cache')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_note_cache"
                        name="note_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.note_cache }"
                        :readonly="isReadOnly('note_cache')"
                        :disabled="isLocked('note_cache')"
                        placeholder="{{ __('PkgApprentissage::realisationCompetence.note_cache') }}"
                        x-model="form.note_cache"
                        @input="markBulkField('note_cache')"
                    >

                    <p class="aui-error" x-show="errors.note_cache" x-text="errors.note_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('etat_realisation_competence_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('etat_realisation_competence_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_realisation_competence_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_competence_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_realisation_competence_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::etatRealisationCompetence.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_etat_realisation_competence_id"
                        name="etat_realisation_competence_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.etat_realisation_competence_id }"
                        :disabled="isLocked('etat_realisation_competence_id') || isReadOnly('etat_realisation_competence_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($etatRealisationCompetences ?? collect()) as $etatRealisationCompetence)
                            <option value="{{ $etatRealisationCompetence->id }}" data-color="{{ $etatRealisationCompetence->sysColor?->hex }}">
                                {{ $etatRealisationCompetence }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.etat_realisation_competence_id" x-text="errors.etat_realisation_competence_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('bareme_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="bareme_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_bareme_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_bareme_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.bareme_cache')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_bareme_cache"
                        name="bareme_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.bareme_cache }"
                        :readonly="isReadOnly('bareme_cache')"
                        :disabled="isLocked('bareme_cache')"
                        placeholder="{{ __('PkgApprentissage::realisationCompetence.bareme_cache') }}"
                        x-model="form.bareme_cache"
                        @input="markBulkField('bareme_cache')"
                    >

                    <p class="aui-error" x-show="errors.bareme_cache" x-text="errors.bareme_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('bareme_non_evalue_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="bareme_non_evalue_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_bareme_non_evalue_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_bareme_non_evalue_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.bareme_non_evalue_cache')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_bareme_non_evalue_cache"
                        name="bareme_non_evalue_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.bareme_non_evalue_cache }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('bareme_non_evalue_cache')"
                        :disabled="isLocked('bareme_non_evalue_cache')"
                        placeholder="{{ __('PkgApprentissage::realisationCompetence.bareme_non_evalue_cache') }}"
                        x-model="form.bareme_non_evalue_cache"
                        @input="markBulkField('bareme_non_evalue_cache')"
                    >

                    <p class="aui-error" x-show="errors.bareme_non_evalue_cache" x-text="errors.bareme_non_evalue_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('dernier_update')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="dernier_update"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_dernier_update"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_dernier_update" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.dernier_update')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_dernier_update"
                        name="dernier_update"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.dernier_update }"
                        :readonly="isReadOnly('dernier_update')"
                        :disabled="isLocked('dernier_update')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.dernier_update"
                        @input="markBulkField('dernier_update')"
                    >

                    <p class="aui-error" x-show="errors.dernier_update" x-text="errors.dernier_update?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('commentaire_formateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="commentaire_formateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_commentaire_formateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_commentaire_formateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.commentaire_formateur')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_commentaire_formateur"
                        name="commentaire_formateur"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.commentaire_formateur }"
                        :readonly="isReadOnly('commentaire_formateur')"
                        :disabled="isLocked('commentaire_formateur')"
                        x-model="form.commentaire_formateur"
                        @input="markBulkField('commentaire_formateur')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.commentaire_formateur" x-text="errors.commentaire_formateur?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.date_debut')) }}</span>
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
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.date_fin')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('progression_ideal_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="progression_ideal_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_progression_ideal_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_progression_ideal_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.progression_ideal_cache')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_progression_ideal_cache"
                        name="progression_ideal_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.progression_ideal_cache }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('progression_ideal_cache')"
                        :disabled="isLocked('progression_ideal_cache')"
                        placeholder="{{ __('PkgApprentissage::realisationCompetence.progression_ideal_cache') }}"
                        x-model="form.progression_ideal_cache"
                        @input="markBulkField('progression_ideal_cache')"
                    >

                    <p class="aui-error" x-show="errors.progression_ideal_cache" x-text="errors.progression_ideal_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('taux_rythme_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="taux_rythme_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_taux_rythme_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_taux_rythme_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.taux_rythme_cache')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_taux_rythme_cache"
                        name="taux_rythme_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.taux_rythme_cache }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('taux_rythme_cache')"
                        :disabled="isLocked('taux_rythme_cache')"
                        placeholder="{{ __('PkgApprentissage::realisationCompetence.taux_rythme_cache') }}"
                        x-model="form.taux_rythme_cache"
                        @input="markBulkField('taux_rythme_cache')"
                    >

                    <p class="aui-error" x-show="errors.taux_rythme_cache" x-text="errors.taux_rythme_cache?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('pourcentage_non_valide_cache')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="pourcentage_non_valide_cache"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_pourcentage_non_valide_cache"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_pourcentage_non_valide_cache" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationCompetence.pourcentage_non_valide_cache')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_pourcentage_non_valide_cache"
                        name="pourcentage_non_valide_cache"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.pourcentage_non_valide_cache }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('pourcentage_non_valide_cache')"
                        :disabled="isLocked('pourcentage_non_valide_cache')"
                        placeholder="{{ __('PkgApprentissage::realisationCompetence.pourcentage_non_valide_cache') }}"
                        x-model="form.pourcentage_non_valide_cache"
                        @input="markBulkField('pourcentage_non_valide_cache')"
                    >

                    <p class="aui-error" x-show="errors.pourcentage_non_valide_cache" x-text="errors.pourcentage_non_valide_cache?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationMicroCompetences'" x-cloak>
            @include('PkgApprentissage::realisationMicroCompetence._index', [
                'isMany' => true,
                'channel' => 'realisationCompetence.realisationMicroCompetences',
                'modalIdPrefix' => 'realisationCompetence-realisationMicroCompetences',
                'includeModals' => false,
                'lockedFields' => ['realisation_competence_id'],
                'microCompetences' => $microCompetences ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatRealisationMicroCompetences' => $etatRealisationMicroCompetences ?? collect(),
                'realisationCompetences' => $realisationCompetences ?? collect(),
                'realisationMicroCompetencePermissions' => $realisationMicroCompetencePermissions ?? ($permissions ?? []),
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
            unset($this->sections['realisationCompetence-form']);
        }, $__env, $__env))();
    }
@endphp
