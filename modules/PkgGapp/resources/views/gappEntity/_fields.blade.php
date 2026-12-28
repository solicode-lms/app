{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'gappEntity';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-gappAttribute') ? [
            'channel' => $channel . '.gappAttributes',
            'foreignKey' => 'gapp_entity_id',
            'tab' => 'gappAttributes',
        ] : null),
        (auth()->user()?->can('index-gappRelation') ? [
            'channel' => $channel . '.gappRelations',
            'foreignKey' => 'gapp_entity_id',
            'tab' => 'gappRelations',
        ] : null),
        (auth()->user()?->can('index-gappAppliedDirective') ? [
            'channel' => $channel . '.gappAppliedDirectives',
            'foreignKey' => 'gapp_entity_id',
            'tab' => 'gappAppliedDirectives',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'gappEntity',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::gappEntity.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::gappEntity.singular'),
        'bulkTitlePrefix' => __('PkgGapp::gappEntity.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'gappEntity_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'gapp_package_id' => '',
            'icon' => '',
            'name' => '',
            'table_name' => '',
            'package_name' => '',
            'generation' => 'full_crud',
            'storage_driver' => 'yaml',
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
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        @if(count($resolvedHasMany) > 0)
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
                <i class="fas fa-cubes"></i>
                <span>{{ __('PkgGapp::gappEntity.singular') }}</span>
            </button>
            @can('index-gappAttribute')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'gappAttributes'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'gappAttributes'">
                <i class="fas fa-columns"></i>
                <span>{{ __('PkgGapp::gappAttribute.plural') }}</span>
            </button>
            @endcan
            @can('index-gappRelation')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'gappRelations'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'gappRelations'">
                <i class="fas fa-project-diagram"></i>
                <span>{{ __('PkgGapp::gappRelation.plural') }}</span>
            </button>
            @endcan
            @can('index-gappAppliedDirective')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'gappAppliedDirectives'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'gappAppliedDirectives'">
                <i class="fas fa-sliders-h"></i>
                <span>{{ __('PkgGapp::gappAppliedDirective.plural') }}</span>
            </button>
            @endcan
        </div>
        @endif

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

            @includeIf('PkgGapp::gappEntity.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-4" x-show="canEditField('gapp_package_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('gapp_package_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="gapp_package_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_gapp_package_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_gapp_package_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappPackage.singular')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappEntity.custom.fields.gapp_package_id'))
                        @include('PkgGapp::gappEntity.custom.fields.gapp_package_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_gapp_package_id"
                        name="gapp_package_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.gapp_package_id }"
                        :disabled="isLocked('gapp_package_id') || isReadOnly('gapp_package_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($gappPackages ?? collect()) as $gappPackage)
                            <option value="{{ $gappPackage->id }}">
                                {{ $gappPackage }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.gapp_package_id" x-text="errors.gapp_package_id?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('icon')">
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
                    @if(view()->exists('PkgGapp::gappEntity.custom.fields.icon'))
                        @include('PkgGapp::gappEntity.custom.fields.icon')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_icon"
                        name="icon"
                        :required="false"
                        :placeholder="'fas fa-table'"
                    />

                    @endif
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
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.name')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappEntity.custom.fields.name'))
                        @include('PkgGapp::gappEntity.custom.fields.name')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_name"
                        name="name"
                        :required="true"
                        :placeholder="'Ex. Tag'"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.name" x-text="errors.name?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('table_name')">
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
                    @if(view()->exists('PkgGapp::gappEntity.custom.fields.table_name'))
                        @include('PkgGapp::gappEntity.custom.fields.table_name')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_table_name"
                        name="table_name"
                        :required="false"
                        :placeholder="'Ex. tags'"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.table_name" x-text="errors.table_name?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('package_name')">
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
                    @if(view()->exists('PkgGapp::gappEntity.custom.fields.package_name'))
                        @include('PkgGapp::gappEntity.custom.fields.package_name')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_package_name"
                        name="package_name"
                        :required="true"
                        :placeholder="'Ex. PkgBlog'"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.package_name" x-text="errors.package_name?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('generation')">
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
                    @if(view()->exists('PkgGapp::gappEntity.custom.fields.generation'))
                        @include('PkgGapp::gappEntity.custom.fields.generation')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_generation"
                        name="generation"
                        :required="true"
                        :placeholder="__('PkgGapp::gappEntity.generation')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.generation" x-text="errors.generation?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('storage_driver')">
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
                    @if(view()->exists('PkgGapp::gappEntity.custom.fields.storage_driver'))
                        @include('PkgGapp::gappEntity.custom.fields.storage_driver')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_storage_driver"
                        name="storage_driver"
                        :required="true"
                        :placeholder="__('PkgGapp::gappEntity.storage_driver')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.storage_driver" x-text="errors.storage_driver?.[0]"></p>
                </div>


                <div class="md:col-span-12" data-gapp-custom-block="audit_summary">
                    @includeIf('PkgGapp::gappEntity.custom.blocks.audit_summary')
                </div>

            </div>

            @includeIf('PkgGapp::gappEntity.custom.slots.form_bottom')
        </form>
        </div>

        @can('index-gappAttribute')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'gappAttributes'" x-cloak>
            @include('PkgGapp::gappAttribute._index', [
                'isMany' => true,
                'channel' => $channel . '.gappAttributes',
                'modalIdPrefix' => $modalIdPrefix . '-gappAttributes',
                'includeModals' => false,
                'lockedFields' => ['gapp_entity_id'],
                'gappEntities' => $gappEntities ?? collect(),
                'gappAttributePermissions' => $gappAttributePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-gappRelation')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'gappRelations'" x-cloak>
            @include('PkgGapp::gappRelation._index', [
                'isMany' => true,
                'channel' => $channel . '.gappRelations',
                'modalIdPrefix' => $modalIdPrefix . '-gappRelations',
                'includeModals' => false,
                'lockedFields' => ['gapp_entity_id'],
                'gappEntities' => $gappEntities ?? collect(),
                'gappRelationPermissions' => $gappRelationPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-gappAppliedDirective')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'gappAppliedDirectives'" x-cloak>
            @include('PkgGapp::gappAppliedDirective._index', [
                'isMany' => true,
                'channel' => $channel . '.gappAppliedDirectives',
                'modalIdPrefix' => $modalIdPrefix . '-gappAppliedDirectives',
                'includeModals' => false,
                'lockedFields' => ['gapp_entity_id'],
                'gappEntities' => $gappEntities ?? collect(),
                'catalogueDirectives' => $catalogueDirectives ?? collect(),
                'gappAppliedDirectivePermissions' => $gappAppliedDirectivePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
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
            unset($this->sections['gappEntity-form']);
        }, $__env, $__env))();
    }
@endphp
