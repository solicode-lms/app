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
                'channel' => 'user.formateurs',
                'foreignKey' => 'user_id',
                'tab' => 'formateurs',
            ],
            [
                'channel' => 'user.userPackageParametres',
                'foreignKey' => 'user_id',
                'tab' => 'userPackageParametres',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAutorisation::user.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAutorisation::user.singular'),
        'bulkTitlePrefix' => __('PkgAutorisation::user.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'user_ids',
        'lockedFields' => $lockedFields,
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
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-user mr-1"></i> {{ __('PkgAutorisation::user.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'formateurs' }"
                   @click.prevent="activeTab = 'formateurs'">
                    <i class="fas fa-user-tie mr-1"></i> {{ __('PkgFormation::formateur.plural') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'userPackageParametres' }"
                   @click.prevent="activeTab = 'userPackageParametres'">
                    <i class="fas fa-table mr-1"></i> {{ __('Core::userPackageParametre.plural') }}
                </a>
            </li>
        </ul>

        <div x-show="activeTab === 'main'">
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form"
              @submit.prevent="submit()"
              novalidate>
            <div class="px-1 pt-1 pb-2">
                <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

                <div class="alert alert-light border py-2 px-3 small mb-3" x-show="mode === 'bulk'" x-cloak>
                    <i class="fas fa-info-circle text-info mr-1"></i>
                    {{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}
                </div>

                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_name">
                            {{ ucfirst(__('PkgAutorisation::user.name')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_name"
                            name="name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.name }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgAutorisation::user.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('email')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="email"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_email"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_email">
                            {{ ucfirst(__('PkgAutorisation::user.email')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_email"
                            name="email"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.email }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgAutorisation::user.email') }}"
                            x-model="form.email"
                            @input="markBulkField('email')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.email" x-text="errors.email?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('email_verified_at')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="email_verified_at"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_email_verified_at"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_email_verified_at">
                            {{ ucfirst(__('PkgAutorisation::user.email_verified_at')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_email_verified_at"
                            name="email_verified_at"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.email_verified_at }"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.email_verified_at"
                            @input="markBulkField('email_verified_at')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.email_verified_at" x-text="errors.email_verified_at?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('password')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="password"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_password"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_password">
                            {{ ucfirst(__('PkgAutorisation::user.password')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_password"
                            name="password"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.password }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgAutorisation::user.password') }}"
                            x-model="form.password"
                            @input="markBulkField('password')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.password" x-text="errors.password?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('must_change_password')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="must_change_password"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_must_change_password"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_must_change_password">
                            {{ ucfirst(__('PkgAutorisation::user.must_change_password')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                id="{{ $modalIdPrefix }}_must_change_password"
                                name="must_change_password"
                                x-model="form.must_change_password"
                                @change="markBulkField('must_change_password')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_must_change_password" x-text="form.must_change_password ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.must_change_password" x-text="errors.must_change_password?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('remember_token')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="remember_token"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_remember_token"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_remember_token">
                            {{ ucfirst(__('PkgAutorisation::user.remember_token')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_remember_token"
                            name="remember_token"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.remember_token }"
                            placeholder="{{ __('PkgAutorisation::user.remember_token') }}"
                            x-model="form.remember_token"
                            @input="markBulkField('remember_token')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.remember_token" x-text="errors.remember_token?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('roles')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="roles"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_roles"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_roles">
                            {{ ucfirst(__('PkgAutorisation::role.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_roles"
                            name="roles[]"
                            class="form-control select2"
                            multiple="multiple"
                        >
                            @foreach(($roles ?? collect()) as $role)
                                <option value="{{ $role->id }}">
                                    {{ $role }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.roles" x-text="errors.roles?.[0]"></div>
                    </div>




                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()" :disabled="submitting">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="submit" class="btn btn-info ml-2" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save mr-1" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </form>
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

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'userPackageParametres'" x-cloak>
            @include('Core::userPackageParametre._index', [
                'isMany' => true,
                'channel' => 'user.userPackageParametres',
                'modalIdPrefix' => 'user-userPackageParametres',
                'includeModals' => false,
                'lockedFields' => ['user_id'],
                'users' => $users ?? collect(),
                'userPackageParametrePermissions' => $userPackageParametrePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
