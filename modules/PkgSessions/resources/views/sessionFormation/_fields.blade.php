{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'sessionFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-sessionValidation') ? [
            'channel' => $channel . '.sessionValidations',
            'foreignKey' => 'session_formation_id',
            'tab' => 'sessionValidations',
        ] : null),
        (auth()->user()?->can('index-alignementUa') ? [
            'channel' => $channel . '.alignementUas',
            'foreignKey' => 'session_formation_id',
            'tab' => 'alignementUas',
        ] : null),
        (auth()->user()?->can('index-livrableSession') ? [
            'channel' => $channel . '.livrableSessions',
            'foreignKey' => 'session_formation_id',
            'tab' => 'livrableSessions',
        ] : null),
        (auth()->user()?->can('index-projet') ? [
            'channel' => $channel . '.projets',
            'foreignKey' => 'session_formation_id',
            'tab' => 'projets',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'sessionFormation',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::sessionFormation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::sessionFormation.singular'),
        'bulkTitlePrefix' => __('PkgSessions::sessionFormation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'sessionFormation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'ordre' => 0,
            'titre' => '',
            'code' => '',
            'thematique' => '',
            'filiere_id' => '',
            'objectifs_pedagogique' => '',
            'titre_prototype' => '',
            'description_prototype' => '',
            'contraintes_prototype' => '',
            'titre_projet' => '',
            'description_projet' => '',
            'contraintes_projet' => '',
            'remarques' => '',
            'date_debut' => '',
            'date_fin' => '',
            'jour_feries_vacances' => '',
        ],
        'urls' => [
            'store' => route('sessionFormations.store'),
            'update' => route('sessionFormations.update', ['sessionFormation' => ':id']),
            'show' => route('sessionFormations.show', ['sessionFormation' => ':id']),
            'bulkUpdate' => route('sessionFormations.bulkUpdate'),
            'dataCalcul' => route('sessionFormations.dataCalcul'),
        ],
    ];
@endphp

@section('sessionFormation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgSessions::sessionFormation.singular')"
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
                <i class="fa-table"></i>
                <span>{{ __('PkgSessions::sessionFormation.singular') }}</span>
            </button>
            @can('index-sessionValidation')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'sessionValidations'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'sessionValidations'">
                <i class="fas fa-check-double"></i>
                <span>{{ __('PkgSessions::sessionValidation.plural') }}</span>
            </button>
            @endcan
            @can('index-alignementUa')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'alignementUas'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'alignementUas'">
                <i class="fa-table"></i>
                <span>{{ __('PkgSessions::alignementUa.plural') }}</span>
            </button>
            @endcan
            @can('index-livrableSession')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'livrableSessions'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'livrableSessions'">
                <i class="fa-table"></i>
                <span>{{ __('PkgSessions::livrableSession.plural') }}</span>
            </button>
            @endcan
            @can('index-projet')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'projets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'projets'">
                <i class="fa-table"></i>
                <span>{{ __('PkgCreationProjet::projet.plural') }}</span>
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

            @includeIf('PkgSessions::sessionFormation.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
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
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.ordre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionFormation.custom.fields.ordre'))
                        @include('PkgSessions::sessionFormation.custom.fields.ordre')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        :required="true"
                        :placeholder="__('PkgSessions::sessionFormation.ordre')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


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
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.code')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionFormation.custom.fields.code'))
                        @include('PkgSessions::sessionFormation.custom.fields.code')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_code"
                        name="code"
                        :required="false"
                        :placeholder="__('PkgSessions::sessionFormation.code')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('thematique')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="thematique"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_thematique"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_thematique" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.thematique')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionFormation.custom.fields.thematique'))
                        @include('PkgSessions::sessionFormation.custom.fields.thematique')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_thematique"
                        name="thematique"
                        :required="false"
                        :placeholder="__('PkgSessions::sessionFormation.thematique')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.thematique" x-text="errors.thematique?.[0]"></p>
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
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionFormation.custom.fields.filiere_id'))
                        @include('PkgSessions::sessionFormation.custom.fields.filiere_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_filiere_id"
                        name="filiere_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.filiere_id }"
                        :disabled="isLocked('filiere_id') || isReadOnly('filiere_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($filieres ?? collect()) as $filiere)
                            <option value="{{ $filiere->id }}">
                                {{ $filiere }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.filiere_id" x-text="errors.filiere_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.date_debut')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionFormation.custom.fields.date_debut'))
                        @include('PkgSessions::sessionFormation.custom.fields.date_debut')
                    @else
                    <x-ui.field.datetime
                        id="{{ $modalIdPrefix }}_date_debut"
                        name="date_debut"
                        :required="false"
                        placeholder="YYYY-MM-DD HH:mm"
                    />

                    @endif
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
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.date_fin')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionFormation.custom.fields.date_fin'))
                        @include('PkgSessions::sessionFormation.custom.fields.date_fin')
                    @else
                    <x-ui.field.datetime
                        id="{{ $modalIdPrefix }}_date_fin"
                        name="date_fin"
                        :required="false"
                        placeholder="YYYY-MM-DD HH:mm"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('jour_feries_vacances')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="jour_feries_vacances"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_jour_feries_vacances"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_jour_feries_vacances" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.jour_feries_vacances')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionFormation.custom.fields.jour_feries_vacances'))
                        @include('PkgSessions::sessionFormation.custom.fields.jour_feries_vacances')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_jour_feries_vacances"
                        name="jour_feries_vacances"
                        :richtext="true"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.jour_feries_vacances" x-text="errors.jour_feries_vacances?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgSessions::sessionFormation.custom.slots.form_bottom')
        </form>
        </div>

        @can('index-sessionValidation')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'sessionValidations'" x-cloak>
            @include('PkgSessions::sessionValidation._index', [
                'isMany' => true,
                'channel' => $channel . '.sessionValidations',
                'modalIdPrefix' => $modalIdPrefix . '-sessionValidations',
                'includeModals' => false,
                'lockedFields' => ['session_formation_id'],
                'sessionFormations' => $sessionFormations ?? collect(),
                'workflowValidationSessions' => $workflowValidationSessions ?? collect(),
                'users' => $users ?? collect(),
                'sessionValidationPermissions' => $sessionValidationPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-alignementUa')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'alignementUas'" x-cloak>
            @include('PkgSessions::alignementUa._index', [
                'isMany' => true,
                'channel' => $channel . '.alignementUas',
                'modalIdPrefix' => $modalIdPrefix . '-alignementUas',
                'includeModals' => false,
                'lockedFields' => ['session_formation_id'],
                'uniteApprentissages' => $uniteApprentissages ?? collect(),
                'sessionFormations' => $sessionFormations ?? collect(),
                'alignementUaPermissions' => $alignementUaPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-livrableSession')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'livrableSessions'" x-cloak>
            @include('PkgSessions::livrableSession._index', [
                'isMany' => true,
                'channel' => $channel . '.livrableSessions',
                'modalIdPrefix' => $modalIdPrefix . '-livrableSessions',
                'includeModals' => false,
                'lockedFields' => ['session_formation_id'],
                'sessionFormations' => $sessionFormations ?? collect(),
                'natureLivrables' => $natureLivrables ?? collect(),
                'livrableSessionPermissions' => $livrableSessionPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-projet')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'projets'" x-cloak>
            @include('PkgCreationProjet::projet._index', [
                'isMany' => true,
                'channel' => $channel . '.projets',
                'modalIdPrefix' => $modalIdPrefix . '-projets',
                'includeModals' => false,
                'lockedFields' => ['session_formation_id'],
                'formateurs' => $formateurs ?? collect(),
                'filieres' => $filieres ?? collect(),
                'groupes' => $groupes ?? collect(),
                'sessionFormations' => $sessionFormations ?? collect(),
                'projetPermissions' => $projetPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        </div>

        <div class="aui-modal-footer justify-between" x-show="activeTab === 'main'">
            <div class="flex items-center gap-2">
                <span class="hidden text-xs sm:inline-flex sm:items-center sm:gap-1" style="color: var(--aui-text-muted);">
                    <kbd class="aui-kbd">Ctrl</kbd>+<kbd class="aui-kbd">S</kbd>
                    <span>{{ __('pour enregistrer') }}</span>
                </span>
                @if(\Illuminate\Support\Facades\Route::has('discussions.workspace'))
                    <button type="button"
                            class="aui-btn aui-btn-soft aui-btn-sm"
                            x-show="mode === 'edit' && entityId"
                            x-cloak
                            @click.prevent="window.dispatchEvent(new CustomEvent('gapp:open-discussions', { detail: { channel: channel, context_type: 'Modules\\PkgSessions\\Models\\SessionFormation', context_id: entityId, discussable_type: 'Modules\\PkgSessions\\Models\\SessionFormation', discussable_id: entityId } }))">
                        <i class="fas fa-comments"></i>
                        <span>{{ __('Discussions') }}</span>
                    </button>
                @endif
            </div>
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
            unset($this->sections['sessionFormation-form']);
        }, $__env, $__env))();
    }
@endphp
