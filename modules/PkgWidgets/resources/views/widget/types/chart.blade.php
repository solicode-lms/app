@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
@endphp
<div class="card mb-0" x-data="{ showHelp: false }">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            @include('PkgWidgets::widget.types._data_literacy_header')
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    @include('PkgWidgets::widget.types._etat_notice')
    @if($canRenderData)
        <div class="card-body">
            @forelse($payload['items'] ?? [] as $bar)
                @php $pct = max(0, min(100, (int) ($bar['value'] ?? 0))); @endphp
                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span>{{ $bar['label'] ?? '—' }}</span>
                        <strong>{{ $bar['value'] ?? 0 }}</strong>
                    </div>
                    <div class="progress progress-xs">
                        <div class="progress-bar bg-info" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-muted small mb-0">{{ __('Aucune donnée graphique disponible.') }}</p>
            @endforelse
        </div>
    @endif
</div>
