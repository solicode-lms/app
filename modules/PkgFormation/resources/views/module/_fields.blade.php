{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'module';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'module',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'module.competences',
                'foreignKey' => 'module_id',
                'tab' => 'competences',
            ],
            [
                'channel' => 'module.realisationModules',
                'foreignKey' => 'module_id',
                'tab' => 'realisationModules',
            ],
            [
                'channel' => 'module.bordereauxOfficiels',
                'foreignKey' => 'module_id',
                'tab' => 'bordereauxOfficiels',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::module.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::module.singular'),
        'bulkTitlePrefix' => __('PkgFormation::module.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'module_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'code' => '',
            'nom' => '',
            'description' => '',
            'masse_horaire' => '',
            'filiere_id' => '',
            'isHaveUa' => false,
        ],
        'urls' => [
            'store' => route('modules.store'),
            'update' => route('modules.update', ['module' => ':id']),
            'show' => route('modules.show', ['module' => ':id']),
            'bulkUpdate' => route('modules.bulkUpdate'),
            'dataCalcul' => route('modules.dataCalcul'),
        ],
    ];
@endphp

@section('module-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgFormation::module.singular')"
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
                <i class="fas fa-puzzle-piece"></i>
                <span>{{ __('PkgFormation::module.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'competences'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'competences'">
                <i class="fas fa-user-graduate"></i>
                <span>{{ __('PkgCompetences::competence.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'realisationModules'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'realisationModules'">
                <i class="fas fa-medal"></i>
                <span>{{ __('PkgApprentissage::realisationModule.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'bordereauxOfficiels'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'bordereauxOfficiels'">
                <i class="fas fa-table"></i>
                <span>{{ __('PkgTableauBord::bordereauxOfficiel.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('code')">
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
                            <span>{{ ucfirst(__('PkgFormation::module.code')) }}</span>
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
                        placeholder="{{ __('PkgFormation::module.code') }}"
                        x-model="form.code"
                        @input="markBulkField('code')"
                    >

                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('nom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::module.nom')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nom"
                        name="nom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.nom }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('nom')"
                        :disabled="isLocked('nom')"
                        placeholder="{{ __('PkgFormation::module.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgFormation::module.description')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('masse_horaire')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="masse_horaire"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_masse_horaire"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_masse_horaire" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::module.masse_horaire')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_masse_horaire"
                        name="masse_horaire"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.masse_horaire }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('masse_horaire')"
                        :disabled="isLocked('masse_horaire')"
                        placeholder="{{ __('PkgFormation::module.masse_horaire') }}"
                        x-model="form.masse_horaire"
                        @input="markBulkField('masse_horaire')"
                    >

                    <p class="aui-error" x-show="errors.masse_horaire" x-text="errors.masse_horaire?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('filiere_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('filiere_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="filiere_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_filiere_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_filiere_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::filiere.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_filiere_id"
                        name="filiere_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.filiere_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('filiere_id') || isReadOnly('filiere_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($filieres ?? collect()) as $filiere)
                            <option value="{{ $filiere->id }}">
                                {{ $filiere }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.filiere_id" x-text="errors.filiere_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('isHaveUa')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="isHaveUa"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_isHaveUa"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_isHaveUa" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::module.isHaveUa')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_isHaveUa" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_isHaveUa"
                            name="isHaveUa"
                            :disabled="isLocked('isHaveUa') || isReadOnly('isHaveUa')"
                            x-model="form.isHaveUa"
                            @change="markBulkField('isHaveUa')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.isHaveUa ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.isHaveUa" x-text="errors.isHaveUa?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'competences'" x-cloak>
            @include('PkgCompetences::competence._index', [
                'isMany' => true,
                'channel' => 'module.competences',
                'modalIdPrefix' => 'module-competences',
                'includeModals' => false,
                'lockedFields' => ['module_id'],
                'modules' => $modules ?? collect(),
                'competencePermissions' => $competencePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationModules'" x-cloak>
            @include('PkgApprentissage::realisationModule._index', [
                'isMany' => true,
                'channel' => 'module.realisationModules',
                'modalIdPrefix' => 'module-realisationModules',
                'includeModals' => false,
                'lockedFields' => ['module_id'],
                'modules' => $modules ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'etatRealisationModules' => $etatRealisationModules ?? collect(),
                'realisationModulePermissions' => $realisationModulePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'bordereauxOfficiels'" x-cloak>
            @include('PkgTableauBord::bordereauxOfficiel._index', [
                'isMany' => true,
                'channel' => 'module.bordereauxOfficiels',
                'modalIdPrefix' => 'module-bordereauxOfficiels',
                'includeModals' => false,
                'lockedFields' => ['module_id'],
                'modules' => $modules ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'genereParUsers' => $genereParUsers ?? collect(),
                'bordereauxOfficielPermissions' => $bordereauxOfficielPermissions ?? ($permissions ?? []),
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
            unset($this->sections['module-form']);
        }, $__env, $__env))();
    }
@endphp
