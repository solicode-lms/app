{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'permission';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'permission',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgAutorisation::permission.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgAutorisation::permission.singular'),
        'bulkTitlePrefix' => __('PkgAutorisation::permission.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'permission_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'guard_name' => '',
            'controller_id' => '',
            'features' => [],
            'roles' => [],
        ],
        'urls' => [
            'store' => route('permissions.store'),
            'update' => route('permissions.update', ['permission' => ':id']),
            'show' => route('permissions.show', ['permission' => ':id']),
            'bulkUpdate' => route('permissions.bulkUpdate'),
            'dataCalcul' => route('permissions.dataCalcul'),
        ],
    ];
@endphp

@section('permission-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgAutorisation::permission.singular')"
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
                            <span>{{ ucfirst(__('PkgAutorisation::permission.name')) }}</span>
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
                        placeholder="{{ __('PkgAutorisation::permission.name') }}"
                        x-model="form.name"
                        @input="markBulkField('name')"
                    >

                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('guard_name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="guard_name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_guard_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_guard_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::permission.guard_name')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_guard_name"
                        name="guard_name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.guard_name }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('guard_name')"
                        :disabled="isLocked('guard_name')"
                        placeholder="{{ __('PkgAutorisation::permission.guard_name') }}"
                        x-model="form.guard_name"
                        @input="markBulkField('guard_name')"
                    >

                    <p class="aui-error" x-show="errors.guard_name" x-text="errors.guard_name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('controller_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('controller_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="controller_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_controller_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_controller_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('Core::sysController.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_controller_id"
                        name="controller_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.controller_id }"
                        :disabled="isLocked('controller_id') || isReadOnly('controller_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($controllers ?? collect()) as $sysController)
                            <option value="{{ $sysController->id }}">
                                {{ $sysController }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.controller_id" x-text="errors.controller_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('features')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="features"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_features"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_features" class="aui-label mb-0">
                            <span>{{ ucfirst(__('Core::feature.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_features"
                        name="features[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.features }"
                        :disabled="isLocked('features') || isReadOnly('features')"
                        multiple="multiple"
                    >
                        @foreach(($features ?? collect()) as $feature)
                            <option value="{{ $feature->id }}">
                                {{ $feature }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.features" x-text="errors.features?.[0]"></p>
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
            unset($this->sections['permission-form']);
        }, $__env, $__env))();
    }
@endphp
