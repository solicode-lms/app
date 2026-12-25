{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'menuItem';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'menuItem',
        'channel' => $channel,
        'titlePrefix' => __('Core::menuItem.singular'),
        'urls' => [
            'show' => route('menuItems.show', ['menuItem' => ':id']),
            'destroy' => route('menuItems.destroy', ['menuItem' => ':id']),
        ],
    ];
@endphp

@section('menuItem-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Détails') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.label')) }}</small>
                        <strong x-text="item.label || '—'"></strong>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.parentIdMenuItems_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.parentIdMenuItems_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('Core::menuItem.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="menuItem in relations.parentIdMenuItems_preview" :key="menuItem.id">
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
            unset($this->sections['menuItem-show']);
        }, $__env, $__env))();
    }
@endphp
