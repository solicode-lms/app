{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'widget';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'widget',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgWidgets::widget.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgWidgets::widget.singular'),
        'bulkTitlePrefix' => __('PkgWidgets::widget.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'widget_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'icon' => '',
            'name' => '',
            'label' => '',
            'definition_metier' => '',
            'type' => '',
            'formule_label' => '',
            'section' => '',
            'is_default_visible' => false,
            'is_active' => false,
            'sys_color_id' => '',
            'roles' => [],
        ],
        'urls' => [
            'store' => route('widgets.store'),
            'update' => route('widgets.update', ['widget' => ':id']),
            'show' => route('widgets.show', ['widget' => ':id']),
            'bulkUpdate' => route('widgets.bulkUpdate'),
            'dataCalcul' => route('widgets.dataCalcul'),
        ],
    ];
@endphp

@section('widget-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgWidgets::widget.singular')"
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
                <div class="md:col-span-2" x-show="canEditField('ordre')">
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
                            <span>{{ ucfirst(__('PkgWidgets::widget.ordre')) }}</span>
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
                        placeholder="{{ __('PkgWidgets::widget.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('icon')">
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
                            <span>{{ ucfirst(__('PkgWidgets::widget.icon')) }}</span>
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
                        placeholder="{{ __('PkgWidgets::widget.icon') }}"
                        x-model="form.icon"
                        @input="markBulkField('icon')"
                    >

                    <p class="aui-error" x-show="errors.icon" x-text="errors.icon?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('name')">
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
                            <span>{{ ucfirst(__('PkgWidgets::widget.name')) }}</span>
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
                        placeholder="{{ __('PkgWidgets::widget.name') }}"
                        x-model="form.name"
                        @input="markBulkField('name')"
                    >

                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('label')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="label"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_label"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_label" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgWidgets::widget.label')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_label"
                        name="label"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.label }"
                        :readonly="isReadOnly('label')"
                        :disabled="isLocked('label')"
                        placeholder="{{ __('PkgWidgets::widget.label') }}"
                        x-model="form.label"
                        @input="markBulkField('label')"
                    >

                    <p class="aui-error" x-show="errors.label" x-text="errors.label?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('definition_metier')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="definition_metier"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_definition_metier"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_definition_metier" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgWidgets::widget.definition_metier')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_definition_metier"
                        name="definition_metier"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.definition_metier }"
                        :readonly="isReadOnly('definition_metier')"
                        :disabled="isLocked('definition_metier')"
                        x-model="form.definition_metier"
                        @input="markBulkField('definition_metier')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.definition_metier" x-text="errors.definition_metier?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgWidgets::widget.type')) }}</span>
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
                        placeholder="{{ __('PkgWidgets::widget.type') }}"
                        x-model="form.type"
                        @input="markBulkField('type')"
                    >

                    <p class="aui-error" x-show="errors.type" x-text="errors.type?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('formule_label')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="formule_label"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_formule_label"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_formule_label" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgWidgets::widget.formule_label')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_formule_label"
                        name="formule_label"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.formule_label }"
                        :readonly="isReadOnly('formule_label')"
                        :disabled="isLocked('formule_label')"
                        placeholder="{{ __('PkgWidgets::widget.formule_label') }}"
                        x-model="form.formule_label"
                        @input="markBulkField('formule_label')"
                    >

                    <p class="aui-error" x-show="errors.formule_label" x-text="errors.formule_label?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('section')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="section"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_section"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_section" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgWidgets::widget.section')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_section"
                        name="section"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.section }"
                        :readonly="isReadOnly('section')"
                        :disabled="isLocked('section')"
                        placeholder="{{ __('PkgWidgets::widget.section') }}"
                        x-model="form.section"
                        @input="markBulkField('section')"
                    >

                    <p class="aui-error" x-show="errors.section" x-text="errors.section?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_default_visible')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_default_visible"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_default_visible"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_default_visible" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgWidgets::widget.is_default_visible')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_default_visible" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_default_visible"
                            name="is_default_visible"
                            :disabled="isLocked('is_default_visible') || isReadOnly('is_default_visible')"
                            x-model="form.is_default_visible"
                            @change="markBulkField('is_default_visible')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_default_visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_default_visible" x-text="errors.is_default_visible?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_active')">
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
                            <span>{{ ucfirst(__('PkgWidgets::widget.is_active')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_active" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_active"
                            name="is_active"
                            :disabled="isLocked('is_active') || isReadOnly('is_active')"
                            x-model="form.is_active"
                            @change="markBulkField('is_active')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_active ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_active" x-text="errors.is_active?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('sys_color_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('sys_color_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sys_color_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sys_color_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sys_color_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('Core::sysColor.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_sys_color_id"
                        name="sys_color_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.sys_color_id }"
                        :disabled="isLocked('sys_color_id') || isReadOnly('sys_color_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($sysColors ?? collect()) as $sysColor)
                            <option value="{{ $sysColor->id }}" data-color="{{ $sysColor->hex }}">
                                {{ $sysColor }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.sys_color_id" x-text="errors.sys_color_id?.[0]"></p>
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
            unset($this->sections['widget-form']);
        }, $__env, $__env))();
    }
@endphp
