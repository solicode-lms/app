@php
    $resolvedSlug = $widgetSlug ?? ($widget?->slug ?? 'widget');
    $resolvedRef = $widgetReference ?? ($widget?->reference ?? null);
    $resolvedGuideAnchor = $guideAnchor ?? null;
    $majFull = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
    $literacyBoxBorderClass = $literacyBoxBorderClass ?? 'border-bottom';
@endphp
<div x-show="showHelp" x-cloak class="bg-light {{ $literacyBoxBorderClass }} px-3 py-2 small text-dark" data-widget-literacy-box="1">
    <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 0.5rem;">
        <span class="d-inline-flex align-items-center" style="gap: 0.35rem;">
            <strong>{{ __('Slug :') }}</strong>
            @include('PkgWidgets::widget.types._header_slug_badge', ['textColor' => '#212529'])
        </span>
        @if(!empty($resolvedRef))
            <span class="text-muted"><strong>{{ __('Handler :') }}</strong> <code>{{ $resolvedRef }}</code></span>
        @endif
    </div>
    @if(!empty($definitionMetier))
        <div class="mb-1"><strong>{{ __('Guide & définition :') }}</strong> {{ $definitionMetier }}</div>
    @else
        <div class="mb-1 text-muted"><strong>{{ __('Guide & définition :') }}</strong> {{ __('Aucune description détaillée renseignée pour ce widget.') }}</div>
    @endif
    @if(!empty($formuleLabel))
        <div class="mb-1"><strong>{{ __('Formule :') }}</strong> <code>{{ $formuleLabel }}</code></div>
    @endif
    @if(!empty($resolvedGuideAnchor))
        @php
            $cleanGuideAnchor = ltrim((string) $resolvedGuideAnchor, '#');
        @endphp
        <div class="mb-1">
            <strong>{{ __('Ancre guide :') }}</strong>
            <button type="button"
                    class="btn btn-link btn-xs p-0 align-baseline text-info"
                    data-widget-guide-anchor-btn="1"
                    data-guide-anchor="{{ $cleanGuideAnchor }}"
                    onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide('', @json($cleanGuideAnchor)); }">
                <code>#{{ $cleanGuideAnchor }}</code>
            </button>
        </div>
    @endif
    <div class="text-muted"><i class="far fa-clock mr-1"></i>{{ __('Dernière mise à jour : :date', ['date' => $majFull]) }}</div>
</div>
