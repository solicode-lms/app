@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $currentEtat = $etat ?? \Modules\PkgWidgets\Enums\WidgetEtatEnum::DISPONIBLE;
    $resolvedColorSlug = $colorSlug ?? \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($widget->sysColor?->reference ?? ($bgColor ?? null), 'info');
    $resolvedIcon = str_contains((string) $icon, 'fa-') && !str_contains((string) $icon, 'fas ') && !str_contains((string) $icon, 'far ')
        ? 'fas ' . $icon
        : $icon;
    $majFormatted = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('H:i') : now()->format('H:i');
    $majFull = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
@endphp

<div class="aui-widget-card flex h-full flex-col justify-between"
     data-syscolor="{{ $resolvedColorSlug }}"
     x-data="{ showHelp: false }">

    <div class="p-3.5">
        {{-- Ligne haute : Titre KPI à gauche + icône info juste à côté du bouton × (fermer) --}}
        <div class="flex items-start justify-between gap-1.5 pr-8">
            <p class="min-w-0 flex-1 whitespace-normal break-words pt-0.5 text-xs font-semibold leading-snug" style="color: var(--aui-text);" title="{{ $title }}">
                {{ $title }}
            </p>
            <div class="flex shrink-0 items-center">
                @include('PkgWidgets::widget.types._data_literacy_header', ['isSmallBox' => true, 'showTimestamp' => false])
            </div>
        </div>

        @if($canRenderData)
            <div class="mt-2.5 flex items-center justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-baseline gap-1.5">
                        @if(isset($payload['display']))
                            <span class="aui-tabular text-2xl font-bold tracking-tight" style="color: var(--aui-text);">
                                {{ $payload['display'] }}
                            </span>
                        @else
                            <span class="aui-tabular text-2xl font-bold tracking-tight" style="color: var(--aui-text);">
                                {{ $payload['count'] ?? 0 }}
                            </span>
                            @if(isset($payload['total']))
                                <span class="aui-tabular text-xs font-medium" style="color: var(--aui-text-muted);">
                                    / {{ $payload['total'] }}
                                </span>
                            @endif
                        @endif

                        @if(!empty($payload['highlight']))
                            @php
                                $allowedHighlightTones = ['neutral', 'brand', 'info', 'success', 'amber', 'warning', 'danger'];
                                $highlightTone = isset($payload['highlight_tone']) && in_array($payload['highlight_tone'], $allowedHighlightTones, true)
                                    ? $payload['highlight_tone']
                                    : null;
                                $highlightTitle = $payload['highlight_title'] ?? null;
                            @endphp
                            @if($highlightTone)
                                <span class="aui-badge aui-badge-{{ $highlightTone }} text-[11px]"
                                      @if(!empty($highlightTitle)) title="{{ $highlightTitle }}" @endif>
                                    {{ $payload['highlight'] }}
                                </span>
                            @else
                                <span class="aui-syscolor-badge text-[11px]"
                                      data-syscolor="{{ $resolvedColorSlug }}"
                                      @if(!empty($highlightTitle)) title="{{ $highlightTitle }}" @endif>
                                    {{ $payload['highlight'] }}
                                </span>
                            @endif
                        @endif
                    </div>

                    @if(!empty($payload['note']))
                        <p class="mt-1 whitespace-normal break-words text-xs leading-snug" style="color: var(--aui-text-secondary);" title="{{ $payload['note'] }}">
                            {{ $payload['note'] }}
                        </p>
                    @elseif(!empty($subtitle))
                        <p class="mt-1 whitespace-normal break-words text-xs leading-snug" style="color: var(--aui-text-muted);" title="{{ $subtitle }}">
                            {{ $subtitle }}
                        </p>
                    @endif
                </div>

                @if(!empty($resolvedIcon))
                    <span class="aui-widget-icon h-9 w-9 text-sm">
                        <i class="{{ $resolvedIcon }}"></i>
                    </span>
                @endif
            </div>

            @if(!empty($payload['action']) && is_array($payload['action']))
                <div class="mt-2.5">
                    @include('PkgWidgets::widget.types._cell', ['cell' => $payload['action']])
                </div>
            @endif
        @else
            <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-xs" data-widget-etat="{{ $currentEtat->value }}">
                <span class="aui-badge {{ $currentEtat->badgeClass() }}">{{ $currentEtat->label() }}</span>
                <span style="color: var(--aui-text-secondary);">{{ $currentResult?->messageEtat }}</span>
            </div>
        @endif
    </div>

    @include('PkgWidgets::widget.types._literacy_box', ['literacyBoxBorderClass' => 'border-t'])

    <div class="flex items-center justify-between gap-2 border-t px-3.5 py-2 text-xs"
         style="border-color: var(--aui-border);">
        <span class="inline-flex items-center gap-1 text-[11px] font-medium aui-tabular"
              style="color: var(--aui-text-muted);"
              title="{{ __('Dernière mise à jour : :date', ['date' => $majFull]) }}">
            <i class="far fa-clock text-[10px]"></i>{{ $majFormatted }}
        </span>

        @if(!empty($payload['link']) && $canRenderData)
            @php
                $isModalDetailLink = str_contains((string) $payload['link'], '/indicateurs/');
            @endphp
            <a href="{{ $payload['link'] }}"
               @if($isModalDetailLink)
                   data-widget-detail-modal-trigger="1"
                   @click.prevent="window.dispatchEvent(new CustomEvent('gapp-open-widget-detail-modal', { detail: { url: @js($payload['link']), title: @js($title) } }))"
               @endif
               class="inline-flex items-center gap-1 font-medium transition hover:underline"
               style="color: var(--aui-link);"
               @if(!$isModalDetailLink && (!empty($payload['link_external']) || str_contains((string) $payload['link'], 'realisationTaches'))) target="_blank" rel="noopener" @endif>
                <span>{{ __('Voir les détails') }}</span>
                <i class="fas fa-arrow-right text-[11px]"></i>
            </a>
        @endif
    </div>
</div>
