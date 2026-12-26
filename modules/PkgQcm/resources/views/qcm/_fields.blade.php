{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'qcm';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'qcm',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'qcm.affectationQcmProjets',
                'foreignKey' => 'qcm_id',
                'tab' => 'affectationQcmProjets',
            ],
            [
                'channel' => 'qcm.questions',
                'foreignKey' => 'qcm_id',
                'tab' => 'questions',
            ],
            [
                'channel' => 'qcm.realisationQcms',
                'foreignKey' => 'qcm_id',
                'tab' => 'realisationQcms',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgQcm::qcm.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgQcm::qcm.singular'),
        'bulkTitlePrefix' => __('PkgQcm::qcm.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'qcm_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'titre' => '',
            'description' => '',
            'duree_minutes' => '',
            'is_duree_limitee' => false,
            'is_publie' => false,
            'formateur_id' => '',
        ],
        'urls' => [
            'store' => route('qcms.store'),
            'update' => route('qcms.update', ['qcm' => ':id']),
            'show' => route('qcms.show', ['qcm' => ':id']),
            'bulkUpdate' => route('qcms.bulkUpdate'),
            'dataCalcul' => route('qcms.dataCalcul'),
        ],
    ];
@endphp

@section('qcm-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgQcm::qcm.singular')"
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
                <i class="fas fa-file-alt"></i>
                <span>{{ __('PkgQcm::qcm.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'affectationQcmProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'affectationQcmProjets'">
                <i class="fas fa-link"></i>
                <span>{{ __('PkgQcm::affectationQcmProjet.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'questions'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'questions'">
                <i class="fas fa-question"></i>
                <span>{{ __('PkgQcm::question.plural') }}</span>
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
                <div class="md:col-span-12" x-show="canEditField('titre')">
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
                            <span>{{ ucfirst(__('PkgQcm::qcm.titre')) }}</span>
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
                        placeholder="{{ __('PkgQcm::qcm.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgQcm::qcm.description')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('duree_minutes')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="duree_minutes"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_duree_minutes"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_duree_minutes" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::qcm.duree_minutes')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_duree_minutes"
                        name="duree_minutes"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.duree_minutes }"
                        :readonly="isReadOnly('duree_minutes')"
                        :disabled="isLocked('duree_minutes')"
                        placeholder="{{ __('PkgQcm::qcm.duree_minutes') }}"
                        x-model="form.duree_minutes"
                        @input="markBulkField('duree_minutes')"
                    >

                    <p class="aui-error" x-show="errors.duree_minutes" x-text="errors.duree_minutes?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_duree_limitee')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_duree_limitee"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_duree_limitee"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_duree_limitee" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::qcm.is_duree_limitee')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_duree_limitee" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_duree_limitee"
                            name="is_duree_limitee"
                            :disabled="isLocked('is_duree_limitee') || isReadOnly('is_duree_limitee')"
                            x-model="form.is_duree_limitee"
                            @change="markBulkField('is_duree_limitee')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_duree_limitee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_duree_limitee" x-text="errors.is_duree_limitee?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_publie')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_publie"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_publie"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_publie" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgQcm::qcm.is_publie')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_publie" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_publie"
                            name="is_publie"
                            :disabled="isLocked('is_publie') || isReadOnly('is_publie')"
                            x-model="form.is_publie"
                            @change="markBulkField('is_publie')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_publie ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_publie" x-text="errors.is_publie?.[0]"></p>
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
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_formateur_id"
                        name="formateur_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.formateur_id }"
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



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'affectationQcmProjets'" x-cloak>
            @include('PkgQcm::affectationQcmProjet._index', [
                'isMany' => true,
                'channel' => 'qcm.affectationQcmProjets',
                'modalIdPrefix' => 'qcm-affectationQcmProjets',
                'includeModals' => false,
                'lockedFields' => ['qcm_id'],
                'qcms' => $qcms ?? collect(),
                'affectationProjets' => $affectationProjets ?? collect(),
                'affectationQcmProjetPermissions' => $affectationQcmProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'questions'" x-cloak>
            @include('PkgQcm::question._index', [
                'isMany' => true,
                'channel' => 'qcm.questions',
                'modalIdPrefix' => 'qcm-questions',
                'includeModals' => false,
                'lockedFields' => ['qcm_id'],
                'qcms' => $qcms ?? collect(),
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'questionPermissions' => $questionPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationQcms'" x-cloak>
            @include('PkgQcm::realisationQcm._index', [
                'isMany' => true,
                'channel' => 'qcm.realisationQcms',
                'modalIdPrefix' => 'qcm-realisationQcms',
                'includeModals' => false,
                'lockedFields' => ['qcm_id'],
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
            unset($this->sections['qcm-form']);
        }, $__env, $__env))();
    }
@endphp
