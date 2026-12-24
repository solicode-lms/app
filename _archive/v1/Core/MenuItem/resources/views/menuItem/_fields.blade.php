@php
    $channel = $channel ?? 'menuItem';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $parentOptions = ($parents ?? collect())->map(static fn ($parent) => [
        'id' => (int) $parent->id,
        'role_id' => (int) $parent->role_id,
        'parent_id' => $parent->parent_id !== null ? (int) $parent->parent_id : null,
        'label' => (string) $parent->label,
        'role_name' => (string) ($parent->role?->name ?? ''),
    ])->values()->all();

    $formModalConfig = [
        'entity' => 'menuItem',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('Core::menuItem.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('Core::menuItem.singular'),
        'bulkTitlePrefix' => __('Core::menuItem.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'menuItem_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'role_id' => '',
            'parent_id' => '',
            'sys_module_id' => '',
            'label' => '',
            'icon' => 'fas fa-circle',
            'route_name' => '',
            'route_params' => null,
            'url_pattern' => '',
            'permission_name' => '',
            'ordre' => 100,
            'is_active' => true,
            'is_custom' => true,
            'reference' => '',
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

<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        <form id="{{ $modalIdPrefix }}-form" class="crud-form custom-form" @submit.prevent="submit()" novalidate>
            <div class="px-1 pt-1 pb-2">
                <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

                <div class="row">
                    <div class="form-group col-12 col-md-4" x-show="canEditField('role_id')">
                        <label for="{{ $modalIdPrefix }}_role_id">
                            {{ ucfirst(__('Core::menuItem.role_id')) }} <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select id="{{ $modalIdPrefix }}_role_id" name="role_id" class="form-control" x-model="form.role_id" @change="markBulkField('role_id')">
                            <option value="">{{ __('Sélectionner...') }}</option>
                            @foreach(($roles ?? collect()) as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.role_id" x-text="errors.role_id?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-4"
                         x-show="canEditField('parent_id')"
                         x-data="{
                             allParents: @js($parentOptions),
                             get filteredParents() {
                                 const roleId = form.role_id ? String(form.role_id) : '';
                                 const currentId = entityId ? String(entityId) : '';
                                 return this.allParents.filter((parent) => {
                                     if (currentId && String(parent.id) === currentId) return false;
                                     if (roleId && String(parent.role_id) !== roleId) return false;
                                     return true;
                                 });
                             }
                         }"
                         x-init="$watch('form.role_id', (newRole, oldRole) => {
                             if (oldRole !== undefined && String(newRole || '') !== String(oldRole || '')) {
                                 const stillValid = filteredParents.some((p) => String(p.id) === String(form.parent_id || ''));
                                 if (!stillValid) {
                                     form.parent_id = '';
                                 }
                             }
                         })">
                        <label for="{{ $modalIdPrefix }}_parent_id">{{ ucfirst(__('Core::menuItem.parent_id')) }}</label>
                        <select id="{{ $modalIdPrefix }}_parent_id"
                                name="parent_id"
                                class="form-control"
                                :class="{ 'is-invalid': errors.parent_id }"
                                x-model="form.parent_id"
                                @change="markBulkField('parent_id')">
                            <option value="">{{ __('(Racine)') }}</option>
                            <template x-for="parent in filteredParents" :key="parent.id">
                                <option :value="String(parent.id)"
                                        :selected="String(form.parent_id || '') === String(parent.id)"
                                        x-text="(parent.role_name ? '[' + parent.role_name + '] ' : '') + parent.label"></option>
                            </template>
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.parent_id" x-text="errors.parent_id?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('sys_module_id')">
                        <label for="{{ $modalIdPrefix }}_sys_module_id">{{ ucfirst(__('Core::menuItem.sys_module_id')) }}</label>
                        <select id="{{ $modalIdPrefix }}_sys_module_id" name="sys_module_id" class="form-control" x-model="form.sys_module_id" @change="markBulkField('sys_module_id')">
                            <option value="">{{ __('Aucun') }}</option>
                            @foreach(($sysModules ?? collect()) as $mod)
                                <option value="{{ $mod->id }}">{{ $mod->name }} ({{ $mod->slug }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group col-12 col-md-6" x-show="canEditField('label')">
                        <label for="{{ $modalIdPrefix }}_label">
                            {{ ucfirst(__('Core::menuItem.label')) }} <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input id="{{ $modalIdPrefix }}_label" name="label" type="text" class="form-control" x-model="form.label" @input="markBulkField('label')">
                        <div class="invalid-feedback d-block" x-show="errors.label" x-text="errors.label?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('icon')">
                        <label for="{{ $modalIdPrefix }}_icon">{{ ucfirst(__('Core::menuItem.icon')) }}</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">
                                    <i :class="form.icon || 'fas fa-circle'"></i>
                                </span>
                            </div>
                            <input id="{{ $modalIdPrefix }}_icon" name="icon" type="text" class="form-control" placeholder="fas fa-circle" x-model="form.icon" @input="markBulkField('icon')">
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.icon" x-text="errors.icon?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-2" x-show="canEditField('ordre')">
                        <label for="{{ $modalIdPrefix }}_ordre">{{ ucfirst(__('Core::menuItem.ordre')) }}</label>
                        <input id="{{ $modalIdPrefix }}_ordre" name="ordre" type="number" class="form-control" x-model="form.ordre" @input="markBulkField('ordre')">
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('route_name')">
                        <label for="{{ $modalIdPrefix }}_route_name">{{ ucfirst(__('Core::menuItem.route_name')) }}</label>
                        <input id="{{ $modalIdPrefix }}_route_name" name="route_name" type="text" class="form-control" placeholder="projets.index" x-model="form.route_name" @input="markBulkField('route_name')">
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('permission_name')">
                        <label for="{{ $modalIdPrefix }}_permission_name">{{ ucfirst(__('Core::menuItem.permission_name')) }}</label>
                        <input id="{{ $modalIdPrefix }}_permission_name" name="permission_name" type="text" class="form-control" placeholder="index-projet" x-model="form.permission_name" @input="markBulkField('permission_name')">
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('url_pattern')">
                        <label for="{{ $modalIdPrefix }}_url_pattern">{{ ucfirst(__('Core::menuItem.url_pattern')) }}</label>
                        <input id="{{ $modalIdPrefix }}_url_pattern" name="url_pattern" type="text" class="form-control" placeholder="admin/PkgCreationProjet*" x-model="form.url_pattern" @input="markBulkField('url_pattern')">
                    </div>

                    <div class="form-group col-12 col-md-6"
                         x-show="canEditField('route_params')"
                         x-data="{
                             routeParamsText: '',
                             syncFromForm() {
                                 const value = form.route_params;
                                 if (value && typeof value === 'object') {
                                     this.routeParamsText = JSON.stringify(value);
                                 } else {
                                     this.routeParamsText = value ? String(value) : '';
                                 }
                             }
                         }"
                         x-init="syncFromForm(); $watch('form.route_params', () => syncFromForm())">
                        <label for="{{ $modalIdPrefix }}_route_params">{{ ucfirst(__('Core::menuItem.route_params')) }}</label>
                        <input id="{{ $modalIdPrefix }}_route_params"
                               name="route_params"
                               type="text"
                               class="form-control"
                               :class="{ 'is-invalid': errors.route_params }"
                               placeholder='{"action":"edit","id":"{auth_id}"}'
                               x-model="routeParamsText"
                               @input="form.route_params = routeParamsText; markBulkField('route_params')">
                        <small class="form-text text-muted">{{ __('JSON optionnel, ex : {"action":"edit","id":"{auth_id}"}') }}</small>
                        <div class="invalid-feedback d-block" x-show="errors.route_params" x-text="errors.route_params?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-6" x-show="canEditField('reference')">
                        <label for="{{ $modalIdPrefix }}_reference">{{ ucfirst(__('Core::menuItem.reference')) }}</label>
                        <input id="{{ $modalIdPrefix }}_reference" name="reference" type="text" class="form-control" x-model="form.reference" @input="markBulkField('reference')">
                        <div class="invalid-feedback d-block" x-show="errors.reference" x-text="errors.reference?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-3 d-flex align-items-center pt-4" x-show="canEditField('is_active')">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="{{ $modalIdPrefix }}_is_active" x-model="form.is_active" @change="markBulkField('is_active')">
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_active">{{ ucfirst(__('Core::menuItem.is_active')) }}</label>
                        </div>
                    </div>

                    <div class="form-group col-12 col-md-3 d-flex align-items-center pt-4" x-show="canEditField('is_custom')">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="{{ $modalIdPrefix }}_is_custom" x-model="form.is_custom" @change="markBulkField('is_custom')">
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_custom">{{ ucfirst(__('Core::menuItem.is_custom')) }}</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()" :disabled="submitting">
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
