@if(!empty($payload['body_top_view']))
    @includeIf($payload['body_top_view'])
@else
    @php
        $defaultTotal = $payload['count'] ?? ($itemsCount ?? ($rowsCount ?? 0));
        $indicatorsList = is_array($payload['indicators'] ?? null) ? $payload['indicators'] : [];
    @endphp
    <div class="aui-widget-subbar flex flex-wrap items-center gap-1.5 border-b px-3.5 py-2">
        @if(!empty($indicatorsList))
            @foreach($indicatorsList as $ind)
                @php
                    $indSlug = \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($ind['bg'] ?? null, 'secondary');
                    $tabKey = isset($ind['tab_key']) && is_string($ind['tab_key']) && $ind['tab_key'] !== '' ? $ind['tab_key'] : null;
                    $filterKey = isset($ind['filter_key']) && is_string($ind['filter_key']) && $ind['filter_key'] !== '' ? $ind['filter_key'] : null;
                @endphp
                @if($tabKey !== null)
                    <button type="button"
                            class="aui-syscolor-badge aui-tabular cursor-pointer transition hover:brightness-95"
                            data-syscolor="{{ $indSlug }}"
                            data-widget-indicator-tab="{{ $tabKey }}"
                            :style="activeTab === @js($tabKey) ? { boxShadow: '0 0 0 2px var(--aui-brand)' } : { opacity: '0.68' }"
                            :aria-pressed="activeTab === @js($tabKey) ? 'true' : 'false'"
                            title="{{ __('Afficher :label', ['label' => $ind['label']]) }}"
                            @click.stop="setActiveTab(@js($tabKey)); if (!showActions) { setDisplayMode('full'); }">
                        {{ $ind['label'] }} : <strong>{{ $ind['value'] }}</strong>
                    </button>
                @elseif($filterKey !== null)
                    <button type="button"
                            class="aui-syscolor-badge aui-tabular cursor-pointer transition hover:brightness-95"
                            data-syscolor="{{ $indSlug }}"
                            data-widget-indicator-filter="{{ $filterKey }}"
                            :style="indicatorPillStyle(@js($filterKey))"
                            :aria-pressed="isIndicatorActive(@js($filterKey)) ? 'true' : 'false'"
                            :title="isIndicatorActive(@js($filterKey)) && @js($filterKey) !== 'all'
                                ? '{{ __('Cliquer pour afficher tout') }}'
                                : '{{ __('Filtrer : :label', ['label' => $ind['label']]) }}'"
                            @click.stop="toggleIndicatorFilter(@js($filterKey))">
                        {{ $ind['label'] }} : <strong>{{ $ind['value'] }}</strong>
                    </button>
                @else
                    <span class="aui-syscolor-badge aui-tabular" data-syscolor="{{ $indSlug }}">
                        {{ $ind['label'] }} : <strong>{{ $ind['value'] }}</strong>
                    </span>
                @endif
            @endforeach
        @else
            <span class="aui-syscolor-badge aui-tabular" data-syscolor="secondary">
                {{ __('Total') }} : <strong>{{ $defaultTotal }}</strong>
            </span>
        @endif
        @if(!empty($payload['is_truncated']))
            <span class="aui-syscolor-badge aui-tabular" data-syscolor="secondary">
                {{ __('Affichés') }} : {{ $payload['display_limit'] ?? 50 }} / {{ $payload['total_items_count'] ?? $defaultTotal }}
            </span>
        @endif
    </div>
@endif
