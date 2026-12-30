{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'workflowValidationSession';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-chapitreValidation') ? [
            'channel' => $channel . '.chapitreValidations',
            'foreignKey' => 'workflow_validation_session_id',
            'tab' => 'chapitreValidations',
        ] : null),
        (auth()->user()?->can('index-sessionValidation') ? [
            'channel' => $channel . '.sessionValidations',
            'foreignKey' => 'workflow_validation_session_id',
            'tab' => 'sessionValidations',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'workflowValidationSession',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::workflowValidationSession.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::workflowValidationSession.singular'),
        'bulkTitlePrefix' => __('PkgSessions::workflowValidationSession.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'workflowValidationSession_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => ['propose_par_user_id'],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'ordre' => 1,
            'code' => '',
            'titre' => '',
            'cible' => 'chapitre',
            'roles_autorises' => 'admin-formateur',
            'is_obligatoire_affectation' => false,
            'statut_proposition' => 'active',
            'is_active' => true,
            'propose_par_user_id' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('workflowValidationSessions.store'),
            'update' => route('workflowValidationSessions.update', ['workflowValidationSession' => ':id']),
            'show' => route('workflowValidationSessions.show', ['workflowValidationSession' => ':id']),
            'bulkUpdate' => route('workflowValidationSessions.bulkUpdate'),
            'dataCalcul' => route('workflowValidationSessions.dataCalcul'),
        ],
    ];
@endphp

@section('workflowValidationSession-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgSessions::workflowValidationSession.singular')"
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
                <i class="fas fa-stream"></i>
                <span>{{ __('PkgSessions::workflowValidationSession.singular') }}</span>
            </button>
            @can('index-chapitreValidation')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'chapitreValidations'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'chapitreValidations'">
                <i class="fas fa-book-reader"></i>
                <span>{{ __('PkgSessions::chapitreValidation.plural') }}</span>
            </button>
            @endcan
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

            @includeIf('PkgSessions::workflowValidationSession.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-4" x-show="canEditField('ordre')">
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
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.ordre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.ordre'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.ordre')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        :required="true"
                        :placeholder="__('PkgSessions::workflowValidationSession.ordre')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('code')">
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
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.code')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.code'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.code')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_code"
                        name="code"
                        :required="true"
                        :placeholder="__('PkgSessions::workflowValidationSession.code')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.titre'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.titre')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        :required="true"
                        :placeholder="__('PkgSessions::workflowValidationSession.titre')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('cible')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="cible"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_cible"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_cible" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.cible')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.cible'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.cible')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_cible"
                        name="cible"
                        :required="true"
                        :placeholder="__('PkgSessions::workflowValidationSession.cible')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.cible" x-text="errors.cible?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('roles_autorises')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="roles_autorises"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_roles_autorises"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_roles_autorises" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.roles_autorises')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.roles_autorises'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.roles_autorises')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_roles_autorises"
                        name="roles_autorises"
                        :required="true"
                        :placeholder="__('PkgSessions::workflowValidationSession.roles_autorises')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.roles_autorises" x-text="errors.roles_autorises?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('is_obligatoire_affectation')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_obligatoire_affectation"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_obligatoire_affectation"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_obligatoire_affectation" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.is_obligatoire_affectation')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.is_obligatoire_affectation'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.is_obligatoire_affectation')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_is_obligatoire_affectation"
                        name="is_obligatoire_affectation"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.is_obligatoire_affectation" x-text="errors.is_obligatoire_affectation?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('statut_proposition')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="statut_proposition"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_statut_proposition"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_statut_proposition" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.statut_proposition')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.statut_proposition'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.statut_proposition')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_statut_proposition"
                        name="statut_proposition"
                        :required="false"
                        :placeholder="__('PkgSessions::workflowValidationSession.statut_proposition')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.statut_proposition" x-text="errors.statut_proposition?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('is_active')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_active"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_active"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_active" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.is_active')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.is_active'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.is_active')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_is_active"
                        name="is_active"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.is_active" x-text="errors.is_active?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('propose_par_user_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('propose_par_user_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="propose_par_user_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_propose_par_user_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_propose_par_user_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.propose_par_user_id'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.propose_par_user_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_propose_par_user_id"
                        name="propose_par_user_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.propose_par_user_id }"
                        :disabled="isLocked('propose_par_user_id') || isReadOnly('propose_par_user_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($proposeParUsers ?? collect()) as $user)
                            <option value="{{ $user->id }}">
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.propose_par_user_id" x-text="errors.propose_par_user_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.description')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::workflowValidationSession.custom.fields.description'))
                        @include('PkgSessions::workflowValidationSession.custom.fields.description')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        :richtext="false"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgSessions::workflowValidationSession.custom.slots.form_bottom')
        </form>
        </div>

        @can('index-chapitreValidation')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'chapitreValidations'" x-cloak>
            @include('PkgSessions::chapitreValidation._index', [
                'isMany' => true,
                'channel' => $channel . '.chapitreValidations',
                'modalIdPrefix' => $modalIdPrefix . '-chapitreValidations',
                'includeModals' => false,
                'lockedFields' => ['workflow_validation_session_id'],
                'chapitres' => $chapitres ?? collect(),
                'workflowValidationSessions' => $workflowValidationSessions ?? collect(),
                'users' => $users ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'chapitreValidationPermissions' => $chapitreValidationPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-sessionValidation')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'sessionValidations'" x-cloak>
            @include('PkgSessions::sessionValidation._index', [
                'isMany' => true,
                'channel' => $channel . '.sessionValidations',
                'modalIdPrefix' => $modalIdPrefix . '-sessionValidations',
                'includeModals' => false,
                'lockedFields' => ['workflow_validation_session_id'],
                'sessionFormations' => $sessionFormations ?? collect(),
                'workflowValidationSessions' => $workflowValidationSessions ?? collect(),
                'users' => $users ?? collect(),
                'sessionValidationPermissions' => $sessionValidationPermissions ?? ($permissions ?? []),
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
            unset($this->sections['workflowValidationSession-form']);
        }, $__env, $__env))();
    }
@endphp
