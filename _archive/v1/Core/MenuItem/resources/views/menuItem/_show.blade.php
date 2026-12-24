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

<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.role_id')) }}</small>
                        <strong x-text="item.role_name || '—'"></strong>
                    </div>
                </div>
                <div class="col-12 col-md-5 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.label')) }}</small>
                        <strong x-text="item.label || '—'"></strong>
                    </div>
                </div>
                <div class="col-12 col-md-3 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.ordre')) }}</small>
                        <strong x-text="item.ordre ?? '—'"></strong>
                    </div>
                </div>
                <div class="col-12 col-md-6 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.route_name')) }}</small>
                        <code x-text="item.route_name || '(Groupe)'"></code>
                    </div>
                </div>
                <div class="col-12 col-md-6 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.permission_name')) }}</small>
                        <span x-text="item.permission_name || '—'"></span>
                    </div>
                </div>
                <div class="col-12 col-md-6 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.url_pattern')) }}</small>
                        <span x-text="item.url_pattern || '—'"></span>
                    </div>
                </div>
                <div class="col-12 col-md-6 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::menuItem.reference')) }}</small>
                        <code class="small" x-text="item.reference || '—'"></code>
                    </div>
                </div>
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
