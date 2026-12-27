{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'catalogueDirective';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'catalogueDirective',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::catalogueDirective.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::catalogueDirective.singular'),
        'bulkTitlePrefix' => __('PkgGapp::catalogueDirective.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'catalogueDirective_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'slug' => '',
            'scope' => '',
            'category' => '',
            'title_fr' => '',
            'type' => '',
            'is_implemented' => false,
            'description' => '',
            'default_value' => '',
            'example_value' => '',
        ],
        'urls' => [
            'store' => route('catalogueDirectives.store'),
            'update' => route('catalogueDirectives.update', ['catalogueDirective' => ':id']),
            'show' => route('catalogueDirectives.show', ['catalogueDirective' => ':id']),
            'bulkUpdate' => route('catalogueDirectives.bulkUpdate'),
            'dataCalcul' => route('catalogueDirectives.dataCalcul'),
        ],
    ];
@endphp

@section('catalogueDirective-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::catalogueDirective.singular')"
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
                <div class="md:col-span-6" x-show="canEditField('slug')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="slug"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_slug"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_slug" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.slug')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_slug"
                        name="slug"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.slug }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('slug')"
                        :disabled="isLocked('slug')"
                        placeholder="{{ __('PkgGapp::catalogueDirective.slug') }}"
                        x-model="form.slug"
                        @input="markBulkField('slug')"
                    >

                    <p class="aui-error" x-show="errors.slug" x-text="errors.slug?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('scope')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="scope"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_scope"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_scope" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.scope')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_scope"
                        name="scope"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.scope }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('scope')"
                        :disabled="isLocked('scope')"
                        placeholder="{{ __('PkgGapp::catalogueDirective.scope') }}"
                        x-model="form.scope"
                        @input="markBulkField('scope')"
                    >

                    <p class="aui-error" x-show="errors.scope" x-text="errors.scope?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('category')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="category"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_category"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_category" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.category')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_category"
                        name="category"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.category }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('category')"
                        :disabled="isLocked('category')"
                        placeholder="{{ __('PkgGapp::catalogueDirective.category') }}"
                        x-model="form.category"
                        @input="markBulkField('category')"
                    >

                    <p class="aui-error" x-show="errors.category" x-text="errors.category?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('title_fr')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="title_fr"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_title_fr"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_title_fr" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.title_fr')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_title_fr"
                        name="title_fr"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.title_fr }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('title_fr')"
                        :disabled="isLocked('title_fr')"
                        placeholder="{{ __('PkgGapp::catalogueDirective.title_fr') }}"
                        x-model="form.title_fr"
                        @input="markBulkField('title_fr')"
                    >

                    <p class="aui-error" x-show="errors.title_fr" x-text="errors.title_fr?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('type')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="type"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_type"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_type" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.type')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_type"
                        name="type"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.type }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('type')"
                        :disabled="isLocked('type')"
                        placeholder="{{ __('PkgGapp::catalogueDirective.type') }}"
                        x-model="form.type"
                        @input="markBulkField('type')"
                    >

                    <p class="aui-error" x-show="errors.type" x-text="errors.type?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_implemented')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_implemented"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_implemented"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_implemented" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.is_implemented')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_implemented" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_implemented"
                            name="is_implemented"
                            :disabled="isLocked('is_implemented') || isReadOnly('is_implemented')"
                            x-model="form.is_implemented"
                            @change="markBulkField('is_implemented')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_implemented ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_implemented" x-text="errors.is_implemented?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.description')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        rows="4"
                        class="aui-textarea"
                        :class="{ 'aui-input-error': errors.description }"
                        :readonly="isReadOnly('description')"
                        :disabled="isLocked('description')"
                        x-model="form.description"
                        @input="markBulkField('description')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('default_value')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="default_value"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_default_value"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_default_value" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.default_value')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_default_value"
                        name="default_value"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.default_value }"
                        :readonly="isReadOnly('default_value')"
                        :disabled="isLocked('default_value')"
                        placeholder="{{ __('PkgGapp::catalogueDirective.default_value') }}"
                        x-model="form.default_value"
                        @input="markBulkField('default_value')"
                    >

                    <p class="aui-error" x-show="errors.default_value" x-text="errors.default_value?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('example_value')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="example_value"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_example_value"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_example_value" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.example_value')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_example_value"
                        name="example_value"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.example_value }"
                        :readonly="isReadOnly('example_value')"
                        :disabled="isLocked('example_value')"
                        placeholder="{{ __('PkgGapp::catalogueDirective.example_value') }}"
                        x-model="form.example_value"
                        @input="markBulkField('example_value')"
                    >

                    <p class="aui-error" x-show="errors.example_value" x-text="errors.example_value?.[0]"></p>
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
            unset($this->sections['catalogueDirective-form']);
        }, $__env, $__env))();
    }
@endphp
