{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'gappRelation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'gappRelation',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::gappRelation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::gappRelation.singular'),
        'bulkTitlePrefix' => __('PkgGapp::gappRelation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'gappRelation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => ['key', 'type', 'target', 'column_name', 'through'],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'gapp_entity_id' => '',
            'key' => '',
            'type' => '',
            'target' => '',
            'column_name' => '',
            'through' => '',
            'display' => '',
        ],
        'urls' => [
            'store' => route('gappRelations.store'),
            'update' => route('gappRelations.update', ['gappRelation' => ':id']),
            'show' => route('gappRelations.show', ['gappRelation' => ':id']),
            'bulkUpdate' => route('gappRelations.bulkUpdate'),
            'dataCalcul' => route('gappRelations.dataCalcul'),
        ],
    ];
@endphp

@section('gappRelation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::gappRelation.singular')"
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

            @includeIf('PkgGapp::gappRelation.custom.slots.form_top')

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
                    @if(view()->exists('PkgGapp::gappRelation.custom.fields.gapp_entity_id'))
                        @include('PkgGapp::gappRelation.custom.fields.gapp_entity_id')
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


                <div class="md:col-span-6" x-show="canEditField('key')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="key"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_key"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_key" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.key')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappRelation.custom.fields.key'))
                        @include('PkgGapp::gappRelation.custom.fields.key')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_key"
                        name="key"
                        :required="true"
                        :placeholder="__('PkgGapp::gappRelation.key')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.key" x-text="errors.key?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('type')">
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
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.type')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappRelation.custom.fields.type'))
                        @include('PkgGapp::gappRelation.custom.fields.type')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_type"
                        name="type"
                        :required="true"
                        :placeholder="__('PkgGapp::gappRelation.type')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.type" x-text="errors.type?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('target')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="target"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_target"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_target" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.target')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappRelation.custom.fields.target'))
                        @include('PkgGapp::gappRelation.custom.fields.target')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_target"
                        name="target"
                        :required="true"
                        :placeholder="__('PkgGapp::gappRelation.target')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.target" x-text="errors.target?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('column_name')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="column_name"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_column_name"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_column_name" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.column_name')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappRelation.custom.fields.column_name'))
                        @include('PkgGapp::gappRelation.custom.fields.column_name')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_column_name"
                        name="column_name"
                        :required="false"
                        :placeholder="__('PkgGapp::gappRelation.column_name')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.column_name" x-text="errors.column_name?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('through')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="through"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_through"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_through" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.through')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappRelation.custom.fields.through'))
                        @include('PkgGapp::gappRelation.custom.fields.through')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_through"
                        name="through"
                        :required="false"
                        :placeholder="__('PkgGapp::gappRelation.through')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.through" x-text="errors.through?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('display')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="display"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_display"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_display" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.display')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappRelation.custom.fields.display'))
                        @include('PkgGapp::gappRelation.custom.fields.display')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_display"
                        name="display"
                        :required="false"
                        :placeholder="__('PkgGapp::gappRelation.display')"
                        help="Mode UI natif : searchable_select, tags, repeater_table ou relation_manager_tab."
                    />

                    @endif
                    <p class="aui-error" x-show="errors.display" x-text="errors.display?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgGapp::gappRelation.custom.slots.form_bottom')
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
            unset($this->sections['gappRelation-form']);
        }, $__env, $__env))();
    }
@endphp
