{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationMicroCompetence';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'realisationMicroCompetence',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'realisationMicroCompetence.realisationUas',
                'foreignKey' => 'realisation_micro_competence_id',
                'tab' => 'realisationUas',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationMicroCompetence.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprentissage::realisationMicroCompetence.singular'),
        'bulkTitlePrefix' => __('PkgApprentissage::realisationMicroCompetence.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationMicroCompetence_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'micro_competence_id' => '',
            'apprenant_id' => '',
            'etat_realisation_micro_competence_id' => '',
            'bareme_non_evalue_cache' => '',
            'lien_livrable' => '',
            'pourcentage_non_valide_cache' => '',
        ],
        'urls' => [
            'store' => route('realisationMicroCompetences.store'),
            'update' => route('realisationMicroCompetences.update', ['realisationMicroCompetence' => ':id']),
            'show' => route('realisationMicroCompetences.show', ['realisationMicroCompetence' => ':id']),
            'bulkUpdate' => route('realisationMicroCompetences.bulkUpdate'),
            'dataCalcul' => route('realisationMicroCompetences.dataCalcul'),
        ],
    ];
@endphp

@section('realisationMicroCompetence-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationMicroCompetence.singular')"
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
                <i class="fas fa-certificate"></i>
                <span>{{ __('PkgApprentissage::realisationMicroCompetence.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationUas'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationUas'">
                <i class="fas fa-tools"></i>
                <span>{{ __('PkgApprentissage::realisationUa.plural') }}</span>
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
                <div class="md:col-span-12" x-show="canEditField('micro_competence_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('micro_competence_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="micro_competence_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_micro_competence_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_micro_competence_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_micro_competence_id"
                        name="micro_competence_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.micro_competence_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('micro_competence_id') || isReadOnly('micro_competence_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($microCompetences ?? collect()) as $microCompetence)
                            <option value="{{ $microCompetence->id }}">
                                {{ $microCompetence }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.micro_competence_id" x-text="errors.micro_competence_id?.[0]"></p>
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


                <div class="md:col-span-6" x-show="canEditField('etat_realisation_micro_competence_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('etat_realisation_micro_competence_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_realisation_micro_competence_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_micro_competence_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_realisation_micro_competence_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::etatRealisationMicroCompetence.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_etat_realisation_micro_competence_id"
                        name="etat_realisation_micro_competence_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.etat_realisation_micro_competence_id }"
                        :disabled="isLocked('etat_realisation_micro_competence_id') || isReadOnly('etat_realisation_micro_competence_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($etatRealisationMicroCompetences ?? collect()) as $etatRealisationMicroCompetence)
                            <option value="{{ $etatRealisationMicroCompetence->id }}" data-color="{{ $etatRealisationMicroCompetence->sysColor?->hex }}">
                                {{ $etatRealisationMicroCompetence }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.etat_realisation_micro_competence_id" x-text="errors.etat_realisation_micro_competence_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.bareme_non_evalue_cache')) }}</span>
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
                        placeholder="{{ __('PkgApprentissage::realisationMicroCompetence.bareme_non_evalue_cache') }}"
                        x-model="form.bareme_non_evalue_cache"
                        @input="markBulkField('bareme_non_evalue_cache')"
                    >

                    <p class="aui-error" x-show="errors.bareme_non_evalue_cache" x-text="errors.bareme_non_evalue_cache?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('lien_livrable')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="lien_livrable"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_lien_livrable"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_lien_livrable" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.lien_livrable')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_lien_livrable"
                        name="lien_livrable"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.lien_livrable }"
                        :readonly="isReadOnly('lien_livrable')"
                        :disabled="isLocked('lien_livrable')"
                        placeholder="{{ __('PkgApprentissage::realisationMicroCompetence.lien_livrable') }}"
                        x-model="form.lien_livrable"
                        @input="markBulkField('lien_livrable')"
                    >

                    <p class="aui-error" x-show="errors.lien_livrable" x-text="errors.lien_livrable?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.pourcentage_non_valide_cache')) }}</span>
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
                        placeholder="{{ __('PkgApprentissage::realisationMicroCompetence.pourcentage_non_valide_cache') }}"
                        x-model="form.pourcentage_non_valide_cache"
                        @input="markBulkField('pourcentage_non_valide_cache')"
                    >

                    <p class="aui-error" x-show="errors.pourcentage_non_valide_cache" x-text="errors.pourcentage_non_valide_cache?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationUas'" x-cloak>
            @include('PkgApprentissage::realisationUa._index', [
                'isMany' => true,
                'channel' => 'realisationMicroCompetence.realisationUas',
                'modalIdPrefix' => 'realisationMicroCompetence-realisationUas',
                'includeModals' => false,
                'lockedFields' => ['realisation_micro_competence_id'],
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'realisationMicroCompetences' => $realisationMicroCompetences ?? collect(),
                'etatRealisationUas' => $etatRealisationUas ?? collect(),
                'realisationUaPermissions' => $realisationUaPermissions ?? ($permissions ?? []),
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
            unset($this->sections['realisationMicroCompetence-form']);
        }, $__env, $__env))();
    }
@endphp
