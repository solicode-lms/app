{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'widget';
    $modalIdPrefix = $modalIdPrefix ?? \Illuminate\Support\Str::slug($channel, '-');
    $detailConfig = [
        'entity' => 'widget',
        'channel' => $channel,
        'modalSelector' => '#' . $modalIdPrefix . '-show-modal',
        'urls' => ['show' => route('widgets.show', ['widget' => ':id'])],
    ];
@endphp

@section('widget-show')
<div id="{{ $modalIdPrefix }}-show-modal"
     class="iziModal"
     data-gapp-modal="show"
     data-entity="widget"
     data-channel="{{ $channel }}">
    <div id="{{ $modalIdPrefix }}-show-container" x-data="entityDetailModal(@js($detailConfig))">
        <script type="application/json" data-gapp-detail-config>@json($detailConfig)</script>

        <div x-show="loading" x-cloak class="text-center py-4">
            <i class="fas fa-spinner fa-spin fa-2x text-info"></i>
        </div>

        <div x-show="!loading" class="p-3">
            <div class="row no-gutters mb-3">
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widget.name') }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widget.reference') }}</small>
                        <span x-text="item.reference || '—'"></span>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('Core::sysColor.singular') }}</small>
                        <template x-if="item.sysColor_hex">
                            <span class="badge" :style="{ backgroundColor: item.sysColor_hex, color: '#ffffff' }" x-text="item.sysColor_name || item.sysColor_hex"></span>
                        </template>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widget.type') }}</small>
                        <span x-text="item.type || '—'"></span>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widget.section') }}</small>
                        <span x-text="item.section || '—'"></span>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widgetUtilisateur.plural') }}</small>
                        <span class="badge badge-info" x-text="relations.widgetUtilisateurs_count ?? 0"></span>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">{{ __('Core::msg.close') }}</button>
            </div>
        </div>
    </div>
</div>
@show
