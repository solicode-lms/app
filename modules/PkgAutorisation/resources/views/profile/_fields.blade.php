{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'profile';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'profile',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAutorisation::profile.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAutorisation::profile.singular'),
        'bulkTitlePrefix' => __('PkgAutorisation::profile.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'profile_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'old_password' => '',
            'password' => '',
            'user_id' => '',
            'phone' => '',
        ],
        'urls' => [
            'store' => route('profiles.store'),
            'update' => route('profiles.update', ['profile' => ':id']),
            'show' => route('profiles.show', ['profile' => ':id']),
            'bulkUpdate' => route('profiles.bulkUpdate'),
            'dataCalcul' => route('profiles.dataCalcul'),
        ],
    ];
@endphp

@section('profile-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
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
                    <div class="form-group col-12 col-md-12" x-show="canEditField('old_password')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="old_password"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_old_password"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_old_password">
                            {{ ucfirst(__('PkgAutorisation::profile.old_password')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_old_password"
                            name="old_password"
                            type="password"
                            class="form-control"
                            :class="{ 'is-invalid': errors.old_password }"
                            placeholder="{{ __('PkgAutorisation::profile.old_password') }}"
                            x-model="form.old_password"
                            @input="markBulkField('old_password')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.old_password" x-text="errors.old_password?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('password')">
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
                            {{ ucfirst(__('PkgAutorisation::profile.password')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_password"
                            name="password"
                            type="password"
                            class="form-control"
                            :class="{ 'is-invalid': errors.password }"
                            placeholder="{{ __('PkgAutorisation::profile.password') }}"
                            x-model="form.password"
                            @input="markBulkField('password')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.password" x-text="errors.password?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('user_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('user_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="user_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_user_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_user_id">
                            {{ ucfirst(__('PkgAutorisation::user.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_user_id"
                            name="user_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.user_id, 'bg-light': isReadOnly('user_id') }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('user_id') || isReadOnly('user_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($users ?? collect()) as $user)
                                <option value="{{ $user->id }}">
                                    {{ $user }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.user_id" x-text="errors.user_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('phone')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="phone"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_phone"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_phone">
                            {{ ucfirst(__('PkgAutorisation::profile.phone')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_phone"
                            name="phone"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.phone, 'bg-light': isReadOnly('phone') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('phone')"
                            :disabled="isLocked('phone')"
                            placeholder="{{ __('PkgAutorisation::profile.phone') }}"
                            x-model="form.phone"
                            @input="markBulkField('phone')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.phone" x-text="errors.phone?.[0]"></div>
                    </div>




                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()">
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
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['profile-form']);
        }, $__env, $__env))();
    }
@endphp
