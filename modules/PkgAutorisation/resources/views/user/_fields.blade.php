{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'user';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'user',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'user.apprenants',
                'foreignKey' => 'user_id',
                'tab' => 'apprenants',
            ],
            [
                'channel' => 'user.formateurs',
                'foreignKey' => 'user_id',
                'tab' => 'formateurs',
            ],
            [
                'channel' => 'user.bordereauxOfficiels',
                'foreignKey' => 'genere_par_user_id',
                'tab' => 'bordereauxOfficiels',
            ],
            [
                'channel' => 'user.evaluateurs',
                'foreignKey' => 'user_id',
                'tab' => 'evaluateurs',
            ],
            [
                'channel' => 'user.profiles',
                'foreignKey' => 'user_id',
                'tab' => 'profiles',
            ],
            [
                'channel' => 'user.notifications',
                'foreignKey' => 'user_id',
                'tab' => 'notifications',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAutorisation::user.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAutorisation::user.singular'),
        'bulkTitlePrefix' => __('PkgAutorisation::user.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'user_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'email' => '',
            'email_verified_at' => '',
            'password' => '',
            'must_change_password' => false,
            'remember_token' => '',
            'roles' => [],
        ],
        'urls' => [
            'store' => route('users.store'),
            'update' => route('users.update', ['user' => ':id']),
            'show' => route('users.show', ['user' => ':id']),
            'bulkUpdate' => route('users.bulkUpdate'),
            'dataCalcul' => route('users.dataCalcul'),
        ],
    ];
@endphp

@section('user-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAutorisation::user.singular')"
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
                <i class="fas fa-user"></i>
                <span>{{ __('PkgAutorisation::user.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'apprenants'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'apprenants'">
                <i class="fas fa-id-card"></i>
                <span>{{ __('PkgApprenants::apprenant.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'formateurs'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'formateurs'">
                <i class="fas fa-user-tie"></i>
                <span>{{ __('PkgFormation::formateur.plural') }}</span>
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
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'evaluateurs'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'evaluateurs'">
                <i class="fas fa-user-check"></i>
                <span>{{ __('PkgEvaluateurs::evaluateur.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'profiles'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'profiles'">
                <i class="fas fa-table"></i>
                <span>{{ __('PkgAutorisation::profile.plural') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'notifications'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'notifications'">
                <i class="fas fa-bell"></i>
                <span>{{ __('PkgNotification::notification.plural') }}</span>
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
                <div class="md:col-span-6" x-show="canEditField('name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.name')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_name"
                        name="name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.name }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('name')"
                        :disabled="isLocked('name')"
                        placeholder="{{ __('PkgAutorisation::user.name') }}"
                        x-model="form.name"
                        @input="markBulkField('name')"
                    >

                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('email')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="email"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_email"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_email" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.email')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_email"
                        name="email"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.email }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('email')"
                        :disabled="isLocked('email')"
                        placeholder="{{ __('PkgAutorisation::user.email') }}"
                        x-model="form.email"
                        @input="markBulkField('email')"
                    >

                    <p class="aui-error" x-show="errors.email" x-text="errors.email?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('email_verified_at')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="email_verified_at"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_email_verified_at"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_email_verified_at" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.email_verified_at')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_email_verified_at"
                        name="email_verified_at"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.email_verified_at }"
                        :readonly="isReadOnly('email_verified_at')"
                        :disabled="isLocked('email_verified_at')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.email_verified_at"
                        @input="markBulkField('email_verified_at')"
                    >

                    <p class="aui-error" x-show="errors.email_verified_at" x-text="errors.email_verified_at?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('password')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="password"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_password"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_password" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.password')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_password"
                        name="password"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.password }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('password')"
                        :disabled="isLocked('password')"
                        placeholder="{{ __('PkgAutorisation::user.password') }}"
                        x-model="form.password"
                        @input="markBulkField('password')"
                    >

                    <p class="aui-error" x-show="errors.password" x-text="errors.password?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('must_change_password')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="must_change_password"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_must_change_password"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_must_change_password" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.must_change_password')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_must_change_password" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_must_change_password"
                            name="must_change_password"
                            :disabled="isLocked('must_change_password') || isReadOnly('must_change_password')"
                            x-model="form.must_change_password"
                            @change="markBulkField('must_change_password')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.must_change_password ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.must_change_password" x-text="errors.must_change_password?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('remember_token')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remember_token"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remember_token"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remember_token" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.remember_token')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_remember_token"
                        name="remember_token"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.remember_token }"
                        :readonly="isReadOnly('remember_token')"
                        :disabled="isLocked('remember_token')"
                        placeholder="{{ __('PkgAutorisation::user.remember_token') }}"
                        x-model="form.remember_token"
                        @input="markBulkField('remember_token')"
                    >

                    <p class="aui-error" x-show="errors.remember_token" x-text="errors.remember_token?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('roles')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="roles"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_roles"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_roles" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::role.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_roles"
                        name="roles[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.roles }"
                        :disabled="isLocked('roles') || isReadOnly('roles')"
                        multiple="multiple"
                    >
                        @foreach(($roles ?? collect()) as $role)
                            <option value="{{ $role->id }}">
                                {{ $role }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.roles" x-text="errors.roles?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'apprenants'" x-cloak>
            @include('PkgApprenants::apprenant._index', [
                'isMany' => true,
                'channel' => 'user.apprenants',
                'modalIdPrefix' => 'user-apprenants',
                'includeModals' => false,
                'lockedFields' => ['user_id'],
                'nationalites' => $nationalites ?? collect(),
                'niveauxScolaires' => $niveauxScolaires ?? collect(),
                'users' => $users ?? collect(),
                'equipeProjets' => $equipeProjets ?? collect(),
                'sousGroupes' => $sousGroupes ?? collect(),
                'groupes' => $groupes ?? collect(),
                'apprenantPermissions' => $apprenantPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'formateurs'" x-cloak>
            @include('PkgFormation::formateur._index', [
                'isMany' => true,
                'channel' => 'user.formateurs',
                'modalIdPrefix' => 'user-formateurs',
                'includeModals' => false,
                'lockedFields' => ['user_id'],
                'users' => $users ?? collect(),
                'specialites' => $specialites ?? collect(),
                'groupes' => $groupes ?? collect(),
                'formateurPermissions' => $formateurPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'bordereauxOfficiels'" x-cloak>
            @include('PkgTableauBord::bordereauxOfficiel._index', [
                'isMany' => true,
                'channel' => 'user.bordereauxOfficiels',
                'modalIdPrefix' => 'user-bordereauxOfficiels',
                'includeModals' => false,
                'lockedFields' => ['genere_par_user_id'],
                'modules' => $modules ?? collect(),
                'groupes' => $groupes ?? collect(),
                'anneeFormations' => $anneeFormations ?? collect(),
                'genereParUsers' => $genereParUsers ?? collect(),
                'bordereauxOfficielPermissions' => $bordereauxOfficielPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'evaluateurs'" x-cloak>
            @include('PkgEvaluateurs::evaluateur._index', [
                'isMany' => true,
                'channel' => 'user.evaluateurs',
                'modalIdPrefix' => 'user-evaluateurs',
                'includeModals' => false,
                'lockedFields' => ['user_id'],
                'users' => $users ?? collect(),
                'affectationProjets' => $affectationProjets ?? collect(),
                'evaluateurPermissions' => $evaluateurPermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'profiles'" x-cloak>
            @include('PkgAutorisation::profile._index', [
                'isMany' => true,
                'channel' => 'user.profiles',
                'modalIdPrefix' => 'user-profiles',
                'includeModals' => false,
                'lockedFields' => ['user_id'],
                'users' => $users ?? collect(),
                'profilePermissions' => $profilePermissions ?? ($permissions ?? []),
            ])
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'notifications'" x-cloak>
            @include('PkgNotification::notification._index', [
                'isMany' => true,
                'channel' => 'user.notifications',
                'modalIdPrefix' => 'user-notifications',
                'includeModals' => false,
                'lockedFields' => ['user_id'],
                'users' => $users ?? collect(),
                'notificationPermissions' => $notificationPermissions ?? ($permissions ?? []),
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
            unset($this->sections['user-form']);
        }, $__env, $__env))();
    }
@endphp
