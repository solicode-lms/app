@php
    $resolvedSlug = $widgetSlug ?? ($widget?->slug ?? 'widget');
    $resolvedRef = $widgetReference ?? ($widget?->reference ?? null);
    $resolvedGuideAnchor = $guideAnchor ?? null;
    $majFull = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
    $literacyBoxBorderClass = $literacyBoxBorderClass ?? 'border-b';
@endphp
<div x-show="showHelp"
     x-cloak
     class="{{ $literacyBoxBorderClass }} space-y-1 px-3.5 py-2.5 text-xs"
     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text);"
     data-widget-literacy-box="1">
    <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center gap-1.5">
            <strong>{{ __('Slug :') }}</strong>
            @include('PkgWidgets::widget.types._header_slug_badge')
        </span>
        @if(!empty($resolvedRef))
            <span style="color: var(--aui-text-muted);"><strong>{{ __('Handler :') }}</strong> <code class="aui-kbd">{{ $resolvedRef }}</code></span>
        @endif
    </div>
    @if(!empty($definitionMetier))
        <div><strong>{{ __('Guide & définition :') }}</strong> {{ $definitionMetier }}</div>
    @else
        <div style="color: var(--aui-text-muted);"><strong>{{ __('Guide & définition :') }}</strong> {{ __('Aucune description détaillée renseignée pour ce widget.') }}</div>
    @endif
    @if(!empty($formuleLabel))
        <div><strong>{{ __('Formule :') }}</strong> <code class="aui-kbd">{{ $formuleLabel }}</code></div>
    @endif
    @if(!empty($resolvedGuideAnchor))
        @php
            $cleanGuideAnchor = ltrim((string) $resolvedGuideAnchor, '#');
        @endphp
        <div>
            <strong>{{ __('Ancre guide :') }}</strong>
            <button type="button"
                    class="font-mono text-xs underline-offset-2 hover:underline"
                    style="color: var(--aui-brand);"
                    data-widget-guide-anchor-btn="1"
                    data-guide-anchor="{{ $cleanGuideAnchor }}"
                    onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide('', @json($cleanGuideAnchor)); }">
                #{{ $cleanGuideAnchor }}
            </button>
        </div>
    @endif
    <div class="text-[11px]" style="color: var(--aui-text-muted);"><i class="far fa-clock mr-1"></i>{{ __('Dernière mise à jour : :date', ['date' => $majFull]) }}</div>
</div>
