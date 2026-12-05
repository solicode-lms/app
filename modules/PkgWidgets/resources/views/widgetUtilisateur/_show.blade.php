{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'widgetUtilisateur';
    $modalIdPrefix = $modalIdPrefix ?? \Illuminate\Support\Str::slug($channel, '-');
    $detailConfig = [
        'entity' => 'widgetUtilisateur',
        'channel' => $channel,
        'modalSelector' => '#' . $modalIdPrefix . '-show-modal',
        'urls' => ['show' => route('widgetUtilisateurs.show', ['widgetUtilisateur' => ':id'])],
    ];
@endphp

@section('widgetUtilisateur-show')
<div id="{{ $modalIdPrefix }}-show-modal"
     class="iziModal"
     data-gapp-modal="show"
     data-entity="widgetUtilisateur"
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
                        <small class="text-muted d-block">{{ __('PkgWidgets::widgetUtilisateur.ordre') }}</small>
                        <strong x-text="item.ordre ?? '—'"></strong>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widgetUtilisateur.titre') }}</small>
                        <span x-text="item.titre || '—'"></span>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widgetUtilisateur.visible') }}</small>
                        <span class="badge" :class="item.visible ? 'badge-success' : 'badge-secondary'" x-text="item.visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>
                <div class="col-12 mb-2 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ __('PkgWidgets::widgetUtilisateur.sous_titre') }}</small>
                        <span x-text="item.sous_titre || '—'"></span>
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
