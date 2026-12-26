{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'notification';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'notification',
        'channel' => $channel,
        'titlePrefix' => __('PkgNotification::notification.singular'),
        'urls' => [
            'show' => route('notifications.show', ['notification' => ':id']),
            'destroy' => route('notifications.destroy', ['notification' => ':id']),
        ],
    ];
@endphp

@section('notification-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgNotification::notification.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgNotification::notification.title')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.title || '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgNotification::notification.type')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.type || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgNotification::notification.message')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.message ? item.message : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgNotification::notification.sent_at')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.sent_at || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgNotification::notification.is_read')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_read ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_read ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.user_name || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgNotification::notification.data')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.data || '—'"></span>
                </div>


            </div>
        </div>

        <div class="aui-modal-footer justify-between">
            <div>
                <button type="button"
                        class="aui-btn aui-btn-danger-soft"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash-alt"></i>
                    <span>{{ __('Core::msg.delete') }}</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-primary"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen"></i>
                    <span>{{ __('Core::msg.edit') }}</span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['notification-show']);
        }, $__env, $__env))();
    }
@endphp
