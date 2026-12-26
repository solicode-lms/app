@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $currentEtat = $etat ?? \Modules\PkgWidgets\Enums\WidgetEtatEnum::DISPONIBLE;
    $resolvedTone = $tone ?? \Modules\PkgWidgets\Widgets\AbstractWidget::resolveActiveUiTone($bgColor ?? null);
    $tonePrefix = $resolvedTone === 'brand' ? '--aui-brand' : "--aui-status-{$resolvedTone}";
    $accentColor = "var({$tonePrefix})";
    $softBg = "var({$tonePrefix}-soft)";
    $softBorder = $resolvedTone === 'brand' ? 'var(--aui-brand-soft-border)' : "var({$tonePrefix}-border)";
    $softText = $resolvedTone === 'brand' ? 'var(--aui-brand-soft-text)' : "var({$tonePrefix}-text)";
    $resolvedIcon = str_contains((string) $icon, 'fa-') && !str_contains((string) $icon, 'fas ') && !str_contains((string) $icon, 'far ')
        ? 'fas ' . $icon
        : $icon;
@endphp

<div class="aui-card flex h-full flex-col justify-between overflow-hidden"
     x-data="{ showHelp: false }"
     style="border-top: 3px solid {{ $accentColor }};">

    <div class="p-3.5">
        {{-- Ligne haute : Titre KPI + Horodatage / Info (espace réservé à droite pour le bouton × / cadenas) --}}
        <div class="flex items-center justify-between gap-2 pr-8">
            <p class="truncate text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);" title="{{ $title }}">
                {{ $title }}
            </p>
            <div class="flex shrink-0 items-center gap-1">
                @include('PkgWidgets::widget.types._data_literacy_header', ['isSmallBox' => true])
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
                            <span class="aui-badge text-[11px]"
                                  style="background-color: {{ $softBg }}; border-color: {{ $softBorder }}; color: {{ $softText }};">
                                {{ $payload['highlight'] }}
                            </span>
                        @endif
                    </div>

                    @if(!empty($payload['note']))
                        <p class="mt-1 truncate text-xs" style="color: var(--aui-text-secondary);" title="{{ $payload['note'] }}">
                            {{ $payload['note'] }}
                        </p>
                    @elseif(!empty($subtitle))
                        <p class="mt-1 truncate text-xs" style="color: var(--aui-text-muted);" title="{{ $subtitle }}">
                            {{ $subtitle }}
                        </p>
                    @endif
                </div>

                @if(!empty($resolvedIcon))
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border text-sm"
                          style="background-color: {{ $softBg }}; border-color: {{ $softBorder }}; color: {{ $softText }};">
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

    @if(!empty($payload['link']) && $canRenderData)
        <a href="{{ $payload['link'] }}"
           class="flex items-center justify-between border-t px-3.5 py-2 text-xs font-medium transition hover:bg-[var(--aui-surface-subtle)]"
           style="border-color: var(--aui-border); color: {{ $softText }};"
           @if(!empty($payload['link_external']) || str_contains((string) $payload['link'], 'realisationTaches')) target="_blank" rel="noopener" @endif>
            <span>{{ __('Voir les détails') }}</span>
            <i class="fas fa-arrow-right text-[11px]"></i>
        </a>
    @endif
</div>
