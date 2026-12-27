{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'gappEntity';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'gappEntity',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::gappEntity.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::gappEntity.singular'),
        'bulkTitlePrefix' => __('PkgGapp::gappEntity.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'gappEntity_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'package_name' => '',
            'table_name' => '',
            'generation' => '',
            'storage_driver' => '',
            'icon' => '',
        ],
        'urls' => [
            'store' => route('gappEntities.store'),
            'update' => route('gappEntities.update', ['gappEntity' => ':id']),
            'show' => route('gappEntities.show', ['gappEntity' => ':id']),
            'bulkUpdate' => route('gappEntities.bulkUpdate'),
            'dataCalcul' => route('gappEntities.dataCalcul'),
        ],
    ];
@endphp

@section('gappEntity-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::gappEntity.singular')"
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
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.name')) }}</span>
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
                        placeholder="{{ __('PkgGapp::gappEntity.name') }}"
                        x-model="form.name"
                        @input="markBulkField('name')"
                    >

                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('package_name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="package_name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_package_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_package_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.package_name')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_package_name"
                        name="package_name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.package_name }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('package_name')"
                        :disabled="isLocked('package_name')"
                        placeholder="{{ __('PkgGapp::gappEntity.package_name') }}"
                        x-model="form.package_name"
                        @input="markBulkField('package_name')"
                    >

                    <p class="aui-error" x-show="errors.package_name" x-text="errors.package_name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('table_name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="table_name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_table_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_table_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.table_name')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_table_name"
                        name="table_name"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.table_name }"
                        :readonly="isReadOnly('table_name')"
                        :disabled="isLocked('table_name')"
                        placeholder="{{ __('PkgGapp::gappEntity.table_name') }}"
                        x-model="form.table_name"
                        @input="markBulkField('table_name')"
                    >

                    <p class="aui-error" x-show="errors.table_name" x-text="errors.table_name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('generation')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="generation"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_generation"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_generation" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.generation')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_generation"
                        name="generation"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.generation }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('generation')"
                        :disabled="isLocked('generation')"
                        placeholder="{{ __('PkgGapp::gappEntity.generation') }}"
                        x-model="form.generation"
                        @input="markBulkField('generation')"
                    >

                    <p class="aui-error" x-show="errors.generation" x-text="errors.generation?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('storage_driver')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="storage_driver"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_storage_driver"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_storage_driver" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.storage_driver')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_storage_driver"
                        name="storage_driver"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.storage_driver }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('storage_driver')"
                        :disabled="isLocked('storage_driver')"
                        placeholder="{{ __('PkgGapp::gappEntity.storage_driver') }}"
                        x-model="form.storage_driver"
                        @input="markBulkField('storage_driver')"
                    >

                    <p class="aui-error" x-show="errors.storage_driver" x-text="errors.storage_driver?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('icon')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="icon"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_icon"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_icon" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.icon')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_icon"
                        name="icon"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.icon }"
                        :readonly="isReadOnly('icon')"
                        :disabled="isLocked('icon')"
                        placeholder="{{ __('PkgGapp::gappEntity.icon') }}"
                        x-model="form.icon"
                        @input="markBulkField('icon')"
                    >

                    <p class="aui-error" x-show="errors.icon" x-text="errors.icon?.[0]"></p>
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
            unset($this->sections['gappEntity-form']);
        }, $__env, $__env))();
    }
@endphp
