{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'microCompetence';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'microCompetence',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'microCompetence.uniteApprentissages',
                'foreignKey' => 'micro_competence_id',
                'tab' => 'uniteApprentissages',
            ],
            [
                'channel' => 'microCompetence.realisationMicroCompetences',
                'foreignKey' => 'micro_competence_id',
                'tab' => 'realisationMicroCompetences',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCompetences::microCompetence.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCompetences::microCompetence.singular'),
        'bulkTitlePrefix' => __('PkgCompetences::microCompetence.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'microCompetence_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'ordre' => '',
            'code' => '',
            'titre' => '',
            'sous_titre' => '',
            'competence_id' => '',
            'lien' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('microCompetences.store'),
            'update' => route('microCompetences.update', ['microCompetence' => ':id']),
            'show' => route('microCompetences.show', ['microCompetence' => ':id']),
            'bulkUpdate' => route('microCompetences.bulkUpdate'),
            'dataCalcul' => route('microCompetences.dataCalcul'),
        ],
    ];
@endphp

@section('microCompetence-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCompetences::microCompetence.singular')"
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
                <i class="fas fa-book"></i>
                <span>{{ __('PkgCompetences::microCompetence.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'uniteApprentissages'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'uniteApprentissages'">
                <i class="fas fa-puzzle-piece"></i>
                <span>{{ __('PkgCompetences::uniteApprentissage.plural') }}</span>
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
                <div class="md:col-span-2" x-show="canEditField('ordre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="ordre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_ordre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_ordre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.ordre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgCompetences::microCompetence.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-2" x-show="canEditField('code')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="code"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_code"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_code" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.code')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_code"
                        name="code"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.code }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('code')"
                        :disabled="isLocked('code')"
                        placeholder="{{ __('PkgCompetences::microCompetence.code') }}"
                        x-model="form.code"
                        @input="markBulkField('code')"
                    >

                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
                </div>


                <div class="md:col-span-8" x-show="canEditField('titre')">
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
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.titre')) }}</span>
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
                        placeholder="{{ __('PkgCompetences::microCompetence.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('sous_titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sous_titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sous_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sous_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.sous_titre')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_sous_titre"
                        name="sous_titre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.sous_titre }"
                        :readonly="isReadOnly('sous_titre')"
                        :disabled="isLocked('sous_titre')"
                        placeholder="{{ __('PkgCompetences::microCompetence.sous_titre') }}"
                        x-model="form.sous_titre"
                        @input="markBulkField('sous_titre')"
                    >

                    <p class="aui-error" x-show="errors.sous_titre" x-text="errors.sous_titre?.[0]"></p>
                </div>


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
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_competence_id"
                        name="competence_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.competence_id }"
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


                <div class="md:col-span-12" x-show="canEditField('lien')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="lien"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_lien"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_lien" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.lien')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_lien"
                        name="lien"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.lien }"
                        :readonly="isReadOnly('lien')"
                        :disabled="isLocked('lien')"
                        placeholder="{{ __('PkgCompetences::microCompetence.lien') }}"
                        x-model="form.lien"
                        @input="markBulkField('lien')"
                    >

                    <p class="aui-error" x-show="errors.lien" x-text="errors.lien?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('description')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="description"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_description"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_description" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::microCompetence.description')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.description }"
                        :readonly="isReadOnly('description')"
                        :disabled="isLocked('description')"
                        x-model="form.description"
                        @input="markBulkField('description')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'uniteApprentissages'" x-cloak>
            @include('PkgCompetences::uniteApprentissage._index', [
                'isMany' => true,
                'channel' => 'microCompetence.uniteApprentissages',
                'modalIdPrefix' => 'microCompetence-uniteApprentissages',
                'includeModals' => false,
                'lockedFields' => ['micro_competence_id'],
                'microCompetences' => $microCompetences ?? collect(),
                'uniteApprentissagePermissions' => $uniteApprentissagePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationMicroCompetences'" x-cloak>
            @include('PkgApprentissage::realisationMicroCompetence._index', [
                'isMany' => true,
                'channel' => 'microCompetence.realisationMicroCompetences',
                'modalIdPrefix' => 'microCompetence-realisationMicroCompetences',
                'includeModals' => false,
                'lockedFields' => ['micro_competence_id'],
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
            unset($this->sections['microCompetence-form']);
        }, $__env, $__env))();
    }
@endphp
