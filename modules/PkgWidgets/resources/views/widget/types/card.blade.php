@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $currentEtat = $etat ?? \Modules\PkgWidgets\Enums\WidgetEtatEnum::DISPONIBLE;
    $resolvedColorSlug = $colorSlug ?? \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($widget->sysColor?->reference ?? ($bgColor ?? null), 'info');
    $resolvedIcon = str_contains((string) $icon, 'fa-') && !str_contains((string) $icon, 'fas ') && !str_contains((string) $icon, 'far ')
        ? 'fas ' . $icon
        : $icon;
    $majFormatted = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('H:i') : now()->format('H:i');
    $majFull = !empty($payload['computed_at_label'])
        ? (string) $payload['computed_at_label']
        : (isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i'));
    $displayMain = $payload['display'] ?? ($payload['display_value'] ?? null);
    $metricsList = is_array($payload['metrics'] ?? null) ? $payload['metrics'] : [];
    $targetWidgets = is_array($payload['target_widgets'] ?? null) ? array_values(array_filter($payload['target_widgets'])) : [];
    $hasRevealTargets = !empty($targetWidgets) && $canRenderData;
@endphp

<div class="aui-widget-card flex h-full flex-col justify-between {{ $hasRevealTargets ? 'cursor-pointer transition hover:shadow-md' : '' }}"
     data-syscolor="{{ $resolvedColorSlug }}"
     @if($hasRevealTargets)
         data-kpi-target-widgets="{{ implode(',', $targetWidgets) }}"
         @click="if (!$event.target.closest('a, button')) { window.dispatchEvent(new CustomEvent('gapp-reveal-target-widgets', { detail: { targets: @js($targetWidgets) } })); }"
     @endif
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
                        @if($displayMain !== null)
                            <span class="aui-tabular text-xl font-bold tracking-tight" style="color: var(--aui-text);">
                                {{ $displayMain }}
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
                    @elseif(!empty($payload['subtitle']))
                        <p class="mt-1 text-xs leading-snug {{ !empty($payload['subtitle_truncate']) ? 'truncate' : 'whitespace-normal break-words' }}"
                           style="color: var(--aui-text-muted);"
                           title="{{ $payload['subtitle_title'] ?? $payload['subtitle'] }}">
                            {{ $payload['subtitle'] }}
                        </p>
                    @elseif(!empty($subtitle))
                        <p class="mt-1 whitespace-normal break-words text-xs leading-snug" style="color: var(--aui-text-muted);" title="{{ $subtitle }}">
                            {{ $subtitle }}
                        </p>
                    @endif
                </div>

                @if(!empty($resolvedIcon))
                    <span class="aui-widget-icon h-9 w-9 shrink-0 text-sm">
                        <i class="{{ $resolvedIcon }}"></i>
                    </span>
                @endif
            </div>

            {{-- Sous-métriques structurées (2 à 3 lignes compactes) --}}
            @if(!empty($metricsList))
                <div class="mt-2.5 space-y-1 border-t pt-2 text-[11px]" style="border-color: var(--aui-border);">
                    @foreach($metricsList as $m)
                        @php
                            $mTone = (string) ($m['tone'] ?? 'muted');
                            $badgeClass = match ($mTone) {
                                'danger' => 'aui-badge-danger',
                                'warning', 'amber' => 'aui-badge-warning',
                                'success' => 'aui-badge-success',
                                'info' => 'aui-badge-info',
                                'indigo', 'brand' => 'aui-badge-brand',
                                default => 'aui-badge-neutral',
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate" style="color: var(--aui-text-secondary);">{{ $m['label'] ?? '' }}</span>
                            <span class="aui-badge {{ $badgeClass }} aui-tabular shrink-0 px-1.5 py-0 text-[10px]">{{ $m['value'] ?? '0' }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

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

        <div class="flex items-center gap-2">
            @if($hasRevealTargets)
                <button type="button"
                        data-kpi-reveal-btn="1"
                        @click.stop="window.dispatchEvent(new CustomEvent('gapp-reveal-target-widgets', { detail: { targets: @js($targetWidgets) } }))"
                        class="inline-flex items-center gap-1 text-[11px] font-medium transition hover:underline"
                        style="color: var(--aui-brand);"
                        title="{{ __('Afficher ou ouvrir le widget détaillé associé') }}">
                    <i class="fas fa-eye text-[10px]"></i>
                    <span>{{ __('Widget') }}</span>
                </button>
            @endif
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
                    <span>{{ __('Détails') }}</span>
                    <i class="fas fa-arrow-right text-[11px]"></i>
                </a>
            @endif
        </div>
    </div>
</div>
