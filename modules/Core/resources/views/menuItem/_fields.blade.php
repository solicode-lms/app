{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'menuItem';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'menuItem',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'menuItem.menuItems',
                'foreignKey' => 'parent_id',
                'tab' => 'menuItems',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('Core::menuItem.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('Core::menuItem.singular'),
        'bulkTitlePrefix' => __('Core::menuItem.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'menuItem_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'parent_id' => '',
            'ordre' => '',
            'role_id' => '',
            'label' => '',
            'icon' => '',
            'route_name' => '',
            'permission_name' => '',
            'is_active' => false,
            'sys_module_id' => '',
            'url_pattern' => '',
            'route_params' => '',
            'is_custom' => false,
        ],
        'urls' => [
            'store' => route('menuItems.store'),
            'update' => route('menuItems.update', ['menuItem' => ':id']),
            'show' => route('menuItems.show', ['menuItem' => ':id']),
            'bulkUpdate' => route('menuItems.bulkUpdate'),
            'dataCalcul' => route('menuItems.dataCalcul'),
        ],
    ];
@endphp

@section('menuItem-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('Core::menuItem.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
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
                <i class="fas fa-table"></i>
                <span>{{ __('Core::menuItem.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'menuItems'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'menuItems'">
                <i class="fas fa-table"></i>
                <span>{{ __('Core::menuItem.plural') }}</span>
            </button>
        </div>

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

            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Général') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-4" x-show="canEditField('role_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('role_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="role_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_role_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_role_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::role.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_role_id"
                        name="role_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.role_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('role_id') || isReadOnly('role_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($roles ?? collect()) as $role)
                            <option value="{{ $role->id }}">
                                {{ $role }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.role_id" x-text="errors.role_id?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'menuItems'" x-cloak>
            @include('Core::menuItem._index', [
                'isMany' => true,
                'channel' => 'menuItem.menuItems',
                'modalIdPrefix' => 'menuItem-menuItems',
                'includeModals' => false,
                'lockedFields' => ['parent_id'],
                'parents' => $parents ?? collect(),
                'roles' => $roles ?? collect(),
                'sysModules' => $sysModules ?? collect(),
                'menuItemPermissions' => $menuItemPermissions ?? ($permissions ?? []),
            ])
        </div>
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
            unset($this->sections['menuItem-form']);
        }, $__env, $__env))();
    }
@endphp
