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
            'password_confirmation' => '',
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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAutorisation::profile.singular')"
    size="lg"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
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
                    <div class="md:col-span-6" x-show="canEditField('user_id')">
                        <div class="mb-1 flex items-center gap-2">
                            <input
                                x-show="mode === 'bulk' && !isLocked('user_id')"
                                x-cloak
                                type="checkbox"
                                class="aui-checkbox"
                                value="user_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_user_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                            <label for="{{ $modalIdPrefix }}_user_id" class="aui-label mb-0">
                                <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                                <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                            </label>
                        </div>
                        <select
                            id="{{ $modalIdPrefix }}_user_id"
                            name="user_id"
                            class="aui-select select2"
                            :class="{ 'aui-input-error': errors.user_id }"
                            :required="mode !== 'bulk' && canEditField('user_id')"
                            :disabled="isLocked('user_id') || isReadOnly('user_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($users ?? collect()) as $user)
                                <option value="{{ $user->id }}">
                                    {{ $user }}
                                </option>
                            @endforeach
                        </select>
                        <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('phone')">
                        <div class="mb-1 flex items-center gap-2">
                            <input
                                x-show="mode === 'bulk'"
                                x-cloak
                                type="checkbox"
                                class="aui-checkbox"
                                value="phone"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_phone"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                            <label for="{{ $modalIdPrefix }}_phone" class="aui-label mb-0">
                                <span>{{ ucfirst(__('PkgAutorisation::profile.phone')) }}</span>
                            </label>
                        </div>
                        <input
                            id="{{ $modalIdPrefix }}_phone"
                            name="phone"
                            type="text"
                            class="aui-input"
                            :class="{ 'aui-input-error': errors.phone }"
                            :readonly="isReadOnly('phone')"
                            :disabled="isLocked('phone')"
                            placeholder="{{ __('PkgAutorisation::profile.phone') }}"
                            x-model="form.phone"
                            @input="markBulkField('phone')"
                        >
                        <p class="aui-error" x-show="errors.phone" x-text="errors.phone?.[0]"></p>
                    </div>

                    <div class="md:col-span-12" x-show="canEditField('old_password') && mode !== 'bulk'">
                        <label for="{{ $modalIdPrefix }}_old_password" class="aui-label">
                            {{ ucfirst(__('PkgAutorisation::profile.old_password')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_old_password"
                            name="old_password"
                            type="password"
                            autocomplete="current-password"
                            class="aui-input"
                            :class="{ 'aui-input-error': errors.old_password }"
                            placeholder="{{ __('PkgAutorisation::profile.old_password') }}"
                            x-model="form.old_password"
                        >
                        <p class="aui-error" x-show="errors.old_password" x-text="errors.old_password?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('password') && mode !== 'bulk'">
                        <label for="{{ $modalIdPrefix }}_password" class="aui-label">
                            {{ ucfirst(__('PkgAutorisation::profile.password')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            class="aui-input"
                            :class="{ 'aui-input-error': errors.password }"
                            placeholder="{{ __('PkgAutorisation::profile.password') }}"
                            x-model="form.password"
                        >
                        <p class="aui-error" x-show="errors.password" x-text="errors.password?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('password_confirmation') && mode !== 'bulk'">
                        <label for="{{ $modalIdPrefix }}_password_confirmation" class="aui-label">
                            {{ ucfirst(__('PkgAutorisation::profile.confirm_password')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            class="aui-input"
                            :class="{ 'aui-input-error': errors.password_confirmation }"
                            placeholder="{{ __('PkgAutorisation::profile.confirm_password') }}"
                            x-model="form.password_confirmation"
                        >
                        <p class="aui-error" x-show="errors.password_confirmation" x-text="errors.password_confirmation?.[0]"></p>
                    </div>
                </div>
            </form>
        </div>

        <div class="aui-modal-footer justify-between">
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
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['profile-form']);
        }, $__env, $__env))();
    }
@endphp
