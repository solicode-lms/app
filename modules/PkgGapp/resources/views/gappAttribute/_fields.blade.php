{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'gappAttribute';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'gappAttribute',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::gappAttribute.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::gappAttribute.singular'),
        'bulkTitlePrefix' => __('PkgGapp::gappAttribute.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'gappAttribute_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'gapp_entity_id' => '',
            'ordre' => '',
            'name' => '',
            'data_type' => 'String',
            'table_visible' => false,
            'in_form' => true,
            'sortable' => false,
            'filterable' => false,
            'required' => false,
            'db_nullable' => true,
            'calculable' => false,
            'calculable_sql' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('gappAttributes.store'),
            'update' => route('gappAttributes.update', ['gappAttribute' => ':id']),
            'show' => route('gappAttributes.show', ['gappAttribute' => ':id']),
            'bulkUpdate' => route('gappAttributes.bulkUpdate'),
            'dataCalcul' => route('gappAttributes.dataCalcul'),
        ],
    ];
@endphp

@section('gappAttribute-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::gappAttribute.singular')"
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

            @includeIf('PkgGapp::gappAttribute.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('gapp_entity_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('gapp_entity_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="gapp_entity_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_gapp_entity_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_gapp_entity_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.gapp_entity_id'))
                        @include('PkgGapp::gappAttribute.custom.fields.gapp_entity_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_gapp_entity_id"
                        name="gapp_entity_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.gapp_entity_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('gapp_entity_id') || isReadOnly('gapp_entity_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($gappEntities ?? collect()) as $gappEntity)
                            <option value="{{ $gappEntity->id }}">
                                {{ $gappEntity }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.gapp_entity_id" x-text="errors.gapp_entity_id?.[0]"></p>
                </div>


                <div class="md:col-span-3" x-show="canEditField('ordre')">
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
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.ordre')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.ordre'))
                        @include('PkgGapp::gappAttribute.custom.fields.ordre')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        :required="false"
                        :placeholder="__('PkgGapp::gappAttribute.ordre')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-5" x-show="canEditField('name')">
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
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.name')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.name'))
                        @include('PkgGapp::gappAttribute.custom.fields.name')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_name"
                        name="name"
                        :required="true"
                        :placeholder="'Ex. titre_complet'"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('data_type')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="data_type"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_data_type"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_data_type" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.data_type')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.data_type'))
                        @include('PkgGapp::gappAttribute.custom.fields.data_type')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_data_type"
                        name="data_type"
                        :required="true"
                        :placeholder="__('PkgGapp::gappAttribute.data_type')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.data_type" x-text="errors.data_type?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('table_visible')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="table_visible"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_table_visible"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_table_visible" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.table_visible')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.table_visible'))
                        @include('PkgGapp::gappAttribute.custom.fields.table_visible')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_table_visible"
                        name="table_visible"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.table_visible" x-text="errors.table_visible?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('in_form')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="in_form"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_in_form"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_in_form" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.in_form')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.in_form'))
                        @include('PkgGapp::gappAttribute.custom.fields.in_form')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_in_form"
                        name="in_form"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.in_form" x-text="errors.in_form?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('sortable')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sortable"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sortable"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sortable" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.sortable')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.sortable'))
                        @include('PkgGapp::gappAttribute.custom.fields.sortable')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_sortable"
                        name="sortable"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.sortable" x-text="errors.sortable?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('filterable')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="filterable"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_filterable"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_filterable" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.filterable')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.filterable'))
                        @include('PkgGapp::gappAttribute.custom.fields.filterable')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_filterable"
                        name="filterable"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.filterable" x-text="errors.filterable?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('required')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="required"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_required"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_required" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.required')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.required'))
                        @include('PkgGapp::gappAttribute.custom.fields.required')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_required"
                        name="required"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.required" x-text="errors.required?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('db_nullable')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="db_nullable"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_db_nullable"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_db_nullable" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.db_nullable')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.db_nullable'))
                        @include('PkgGapp::gappAttribute.custom.fields.db_nullable')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_db_nullable"
                        name="db_nullable"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.db_nullable" x-text="errors.db_nullable?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('calculable')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="calculable"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_calculable"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_calculable" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.calculable')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.calculable'))
                        @include('PkgGapp::gappAttribute.custom.fields.calculable')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_calculable"
                        name="calculable"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.calculable" x-text="errors.calculable?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('calculable_sql')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="calculable_sql"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_calculable_sql"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_calculable_sql" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.calculable_sql')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.calculable_sql'))
                        @include('PkgGapp::gappAttribute.custom.fields.calculable_sql')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_calculable_sql"
                        name="calculable_sql"
                        :richtext="false"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.calculable_sql" x-text="errors.calculable_sql?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.description')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAttribute.custom.fields.description'))
                        @include('PkgGapp::gappAttribute.custom.fields.description')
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

            @includeIf('PkgGapp::gappAttribute.custom.slots.form_bottom')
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
            unset($this->sections['gappAttribute-form']);
        }, $__env, $__env))();
    }
@endphp
