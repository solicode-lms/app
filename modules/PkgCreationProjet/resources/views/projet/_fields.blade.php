{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'projet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-affectationProjet') ? [
            'channel' => $channel . '.affectationProjets',
            'foreignKey' => 'projet_id',
            'tab' => 'affectationProjets',
        ] : null),
        (auth()->user()?->can('index-mobilisationUa') ? [
            'channel' => $channel . '.mobilisationUas',
            'foreignKey' => 'projet_id',
            'tab' => 'mobilisationUas',
        ] : null),
        (auth()->user()?->can('index-equipeProjet') ? [
            'channel' => $channel . '.equipeProjets',
            'foreignKey' => 'projet_id',
            'tab' => 'equipeProjets',
        ] : null),
        (auth()->user()?->can('index-tache') ? [
            'channel' => $channel . '.taches',
            'foreignKey' => 'projet_id',
            'tab' => 'taches',
        ] : null),
        (auth()->user()?->can('index-livrable') ? [
            'channel' => $channel . '.livrables',
            'foreignKey' => 'projet_id',
            'tab' => 'livrables',
        ] : null),
        (auth()->user()?->can('index-resource') ? [
            'channel' => $channel . '.resources',
            'foreignKey' => 'projet_id',
            'tab' => 'resources',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'projet',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCreationProjet::projet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCreationProjet::projet.singular'),
        'bulkTitlePrefix' => __('PkgCreationProjet::projet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'projet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => ['filiere_id', 'groupe_id', 'session_formation_id'],
        'readOnlyFields' => [],
        'computedFields' => [
            'session_formation_id' => ['targets' => ['filiere_id', 'titre', 'travail_a_faire', 'critere_de_travail']],
        ],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'localStorageKey' => 'gapp_defaults_projet',
        'localStorageFields' => ['is_auto_insert_chapitres', 'is_auto_calcule_note_realisation'],
        'defaultFields' => [
            'filiere_id' => '',
            'ordre' => 1,
            'groupe_id' => '',
            'session_formation_id' => '',
            'titre' => '',
            'travail_a_faire' => '',
            'critere_de_travail' => '',
            'formateur_id' => '',
            'is_auto_insert_chapitres' => false,
            'is_auto_calcule_note_realisation' => false,
        ],
        'urls' => [
            'store' => route('projets.store'),
            'update' => route('projets.update', ['projet' => ':id']),
            'show' => route('projets.show', ['projet' => ':id']),
            'bulkUpdate' => route('projets.bulkUpdate'),
            'dataCalcul' => route('projets.dataCalcul'),
        ],
    ];
@endphp

@section('projet-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCreationProjet::projet.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        @if(count($resolvedHasMany) > 0)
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
                <i class="fas fa-rocket"></i>
                <span>{{ __('PkgCreationProjet::projet.singular') }}</span>
            </button>
            @can('index-affectationProjet')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'affectationProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'affectationProjets'">
                <i class="fas fa-calendar-check"></i>
                <span>{{ __('PkgRealisationProjets::affectationProjet.plural') }}</span>
            </button>
            @endcan
            @can('index-mobilisationUa')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'mobilisationUas'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'mobilisationUas'">
                <i class="fas  fa-seedling"></i>
                <span>{{ __('PkgCreationProjet::mobilisationUa.plural') }}</span>
            </button>
            @endcan
            @can('index-equipeProjet')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'equipeProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'equipeProjets'">
                <i class="fas fa-users"></i>
                <span>{{ __('PkgCreationProjet::equipeProjet.plural') }}</span>
            </button>
            @endcan
            @can('index-tache')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'taches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'taches'">
                <i class="fas fa-tasks"></i>
                <span>{{ __('PkgCreationTache::tache.plural') }}</span>
            </button>
            @endcan
            @can('index-livrable')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'livrables'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'livrables'">
                <i class="fas fa-file-alt"></i>
                <span>{{ __('PkgCreationProjet::livrable.plural') }}</span>
            </button>
            @endcan
            @can('index-resource')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'resources'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'resources'">
                <i class="fas fa-book"></i>
                <span>{{ __('PkgCreationProjet::resource.plural') }}</span>
            </button>
            @endcan
        </div>
        @endif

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
                        data-target-dynamic-dropdown="#session_formation_id, #groupe_id"
                        data-target-dynamic-dropdown-api-url="{{ route('sessionFormations.getData') . ',' . route('groupes.getData') }}"
                        data-target-dynamic-dropdown-filter="filiere_id, filiere_id"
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


                <div class="md:col-span-6" x-show="canEditField('ordre')">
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
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.ordre')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgCreationProjet::projet.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('groupe_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('groupe_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="groupe_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_groupe_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_groupe_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_groupe_id"
                        name="groupe_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.groupe_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('groupe_id') || isReadOnly('groupe_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($groupes ?? collect()) as $groupe)
                            <option value="{{ $groupe->id }}">
                                {{ $groupe }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.groupe_id" x-text="errors.groupe_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('session_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('session_formation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="session_formation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_session_formation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_session_formation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_session_formation_id"
                        name="session_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.session_formation_id }"
                        :disabled="isLocked('session_formation_id') || isReadOnly('session_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($sessionFormations ?? collect()) as $sessionFormation)
                            <option value="{{ $sessionFormation->id }}">
                                {{ $sessionFormation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.session_formation_id" x-text="errors.session_formation_id?.[0]"></p>
                </div>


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
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.titre')) }}</span>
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
                        placeholder="{{ __('PkgCreationProjet::projet.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('travail_a_faire')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="travail_a_faire"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_travail_a_faire"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_travail_a_faire" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.travail_a_faire')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_travail_a_faire"
                        name="travail_a_faire"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.travail_a_faire }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('travail_a_faire')"
                        :disabled="isLocked('travail_a_faire')"
                        x-model="form.travail_a_faire"
                        @input="markBulkField('travail_a_faire')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.travail_a_faire" x-text="errors.travail_a_faire?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('critere_de_travail')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="critere_de_travail"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_critere_de_travail"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_critere_de_travail" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.critere_de_travail')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_critere_de_travail"
                        name="critere_de_travail"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.critere_de_travail }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('critere_de_travail')"
                        :disabled="isLocked('critere_de_travail')"
                        x-model="form.critere_de_travail"
                        @input="markBulkField('critere_de_travail')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.critere_de_travail" x-text="errors.critere_de_travail?.[0]"></p>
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


                <div class="md:col-span-6" x-show="canEditField('is_auto_insert_chapitres')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_auto_insert_chapitres"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_auto_insert_chapitres"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_auto_insert_chapitres" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.is_auto_insert_chapitres')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_auto_insert_chapitres" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_auto_insert_chapitres"
                            name="is_auto_insert_chapitres"
                            :disabled="isLocked('is_auto_insert_chapitres') || isReadOnly('is_auto_insert_chapitres')"
                            x-model="form.is_auto_insert_chapitres"
                            @change="markBulkField('is_auto_insert_chapitres')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_auto_insert_chapitres ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_auto_insert_chapitres" x-text="errors.is_auto_insert_chapitres?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_auto_calcule_note_realisation')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_auto_calcule_note_realisation"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_auto_calcule_note_realisation"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_auto_calcule_note_realisation" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.is_auto_calcule_note_realisation')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_auto_calcule_note_realisation" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_auto_calcule_note_realisation"
                            name="is_auto_calcule_note_realisation"
                            :disabled="isLocked('is_auto_calcule_note_realisation') || isReadOnly('is_auto_calcule_note_realisation')"
                            x-model="form.is_auto_calcule_note_realisation"
                            @change="markBulkField('is_auto_calcule_note_realisation')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_auto_calcule_note_realisation ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_auto_calcule_note_realisation" x-text="errors.is_auto_calcule_note_realisation?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        @can('index-affectationProjet')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'affectationProjets'" x-cloak>
            @include('PkgRealisationProjets::affectationProjet._index', [
                'isMany' => true,
                'channel' => $channel . '.affectationProjets',
                'modalIdPrefix' => $modalIdPrefix . '-affectationProjets',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'projets' => $projets ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'evaluateurs' => $evaluateurs ?? collect(),
                'affectationProjetPermissions' => $affectationProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-mobilisationUa')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'mobilisationUas'" x-cloak>
            @include('PkgCreationProjet::mobilisationUa._index', [
                'isMany' => true,
                'channel' => $channel . '.mobilisationUas',
                'modalIdPrefix' => $modalIdPrefix . '-mobilisationUas',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'projets' => $projets ?? collect(),
                'mobilisationUaPermissions' => $mobilisationUaPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-equipeProjet')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'equipeProjets'" x-cloak>
            @include('PkgCreationProjet::equipeProjet._index', [
                'isMany' => true,
                'channel' => $channel . '.equipeProjets',
                'modalIdPrefix' => $modalIdPrefix . '-equipeProjets',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'sysColors' => $sysColors ?? collect(),
                'projets' => $projets ?? collect(),
                'apprenants' => $apprenants ?? collect(),
                'equipeProjetPermissions' => $equipeProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-tache')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'taches'" x-cloak>
            @include('PkgCreationTache::tache._index', [
                'isMany' => true,
                'channel' => $channel . '.taches',
                'modalIdPrefix' => $modalIdPrefix . '-taches',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'projets' => $projets ?? collect(),
                'equipeProjets' => $equipeProjets ?? collect(),
                'phaseProjets' => $phaseProjets ?? collect(),
                'phaseEvaluations' => $phaseEvaluations ?? collect(),
                'chapitres' => $chapitres ?? collect(),
                'mobilisationUas' => $mobilisationUas ?? collect(),
                'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
                'livrables' => $livrables ?? collect(),
                'tachePermissions' => $tachePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-livrable')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'livrables'" x-cloak>
            @include('PkgCreationProjet::livrable._index', [
                'isMany' => true,
                'channel' => $channel . '.livrables',
                'modalIdPrefix' => $modalIdPrefix . '-livrables',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'natureLivrables' => $natureLivrables ?? collect(),
                'projets' => $projets ?? collect(),
                'taches' => $taches ?? collect(),
                'livrablePermissions' => $livrablePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-resource')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'resources'" x-cloak>
            @include('PkgCreationProjet::resource._index', [
                'isMany' => true,
                'channel' => $channel . '.resources',
                'modalIdPrefix' => $modalIdPrefix . '-resources',
                'includeModals' => false,
                'lockedFields' => ['projet_id'],
                'projets' => $projets ?? collect(),
                'resourcePermissions' => $resourcePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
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
            unset($this->sections['projet-form']);
        }, $__env, $__env))();
    }
@endphp
