{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'role';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'role',
        'channel' => $channel,
        'titlePrefix' => __('PkgAutorisation::role.singular'),
        'urls' => [
            'show' => route('roles.show', ['role' => ':id']),
            'destroy' => route('roles.destroy', ['role' => ':id']),
        ],
    ];
@endphp

@section('role-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::role.name')) }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::role.guard_name')) }}</small>
                        <span x-text="item.guard_name || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::role.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgAutorisation::permission.plural')) }}</small>
                        <template x-if="(item.permissions_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.permissions_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.name"></span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgWidgets::widget.plural')) }}</small>
                        <template x-if="(item.widgets_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.widgets_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.name"></span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgAutorisation::user.plural')) }}</small>
                        <template x-if="(item.users_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.users_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.name"></span>
                        </template>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.menuItems_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.menuItems_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('Core::menuItem.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="menuItem in relations.menuItems_preview" :key="menuItem.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="menuItem.label || ('#' + menuItem.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="menuItem.is_active ? 'badge-success' : 'badge-secondary'"
                                              x-text="menuItem.is_active ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="modal-footer px-0 pb-0 pt-3 mt-2 border-top d-flex justify-content-between align-items-center">
            <div>
                <button type="button"
                        class="btn btn-outline-danger"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash mr-1"></i> {{ __('Core::msg.delete') }}
                </button>
            </div>
            <div>
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="button"
                        class="btn btn-info ml-2"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen-square mr-1"></i> {{ __('Core::msg.edit') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['role-show']);
        }, $__env, $__env))();
    }
@endphp
