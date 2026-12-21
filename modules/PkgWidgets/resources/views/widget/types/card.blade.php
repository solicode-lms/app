@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $currentEtat = $etat ?? \Modules\PkgWidgets\Enums\WidgetEtatEnum::DISPONIBLE;
@endphp
<div class="small-box mb-0" x-data="{ showHelp: false }" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
    <div class="d-flex justify-content-end align-items-center px-2 pt-1 pr-4" style="position: relative; z-index: 2;">
        @include('PkgWidgets::widget.types._data_literacy_header', ['isSmallBox' => true])
    </div>
    <div class="inner pt-1">
        @if($canRenderData)
            @if(isset($payload['display']))
                <h3>{{ $payload['display'] }}</h3>
            @else
                <h3>
                    {{ $payload['count'] ?? 0 }}
                    @if(isset($payload['total']))
                        <small class="font-weight-normal" style="opacity: 0.85;">/ {{ $payload['total'] }}</small>
                    @endif
                </h3>
            @endif
            <p class="font-weight-bold mb-1">{{ $title }}</p>
            @if(!empty($payload['highlight']))
                <p class="mb-1">
                    <span class="badge badge-light text-dark">{{ $payload['highlight'] }}</span>
                </p>
            @endif
            @if(!empty($payload['note']))
                <p class="small mb-1" style="opacity: 0.95;">{{ $payload['note'] }}</p>
            @elseif(!empty($subtitle))
                <p class="small mb-0" style="opacity: 0.9;">{{ $subtitle }}</p>
            @endif
            @if(!empty($payload['action']) && is_array($payload['action']))
                <div class="mt-2">
                    @include('PkgWidgets::widget.types._cell', ['cell' => $payload['action']])
                </div>
            @endif
        @else
            <p class="font-weight-bold mb-1">{{ $title }}</p>
            <div class="mb-0" data-widget-etat="{{ $currentEtat->value }}">
                <span class="badge {{ $currentEtat->badgeClass() }} mr-1">{{ $currentEtat->label() }}</span>
                <span class="small">{{ $currentResult?->messageEtat }}</span>
            </div>
        @endif
    </div>
    <div class="icon">
        <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }}"></i>
    </div>
    @include('PkgWidgets::widget.types._literacy_box', ['literacyBoxBorderClass' => 'border-top'])
    @if(!empty($payload['link']) && $canRenderData)
        <a href="{{ $payload['link'] }}"
           class="small-box-footer"
           style="color: {{ $textColor }};"
           @if(!empty($payload['link_external']) || str_contains((string) $payload['link'], 'realisationTaches')) target="_blank" rel="noopener" @endif>
            {{ __('Voir les détails') }} <i class="fas fa-arrow-circle-right ml-1"></i>
        </a>
    @endif
</div>
