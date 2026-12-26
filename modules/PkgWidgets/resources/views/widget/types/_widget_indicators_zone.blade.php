@if(!empty($payload['body_top_view']))
    @includeIf($payload['body_top_view'])
@else
    @php
        $defaultTotal = $payload['count'] ?? ($itemsCount ?? ($rowsCount ?? 0));
        $indicatorsList = is_array($payload['indicators'] ?? null) ? $payload['indicators'] : [];
    @endphp
    <div class="flex flex-wrap items-center gap-1.5 border-b px-3.5 py-2"
         style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
        @if(!empty($indicatorsList))
            @foreach($indicatorsList as $ind)
                @php
                    $indTone = \Modules\PkgWidgets\Widgets\AbstractWidget::resolveActiveUiTone($ind['bg'] ?? null);
                @endphp
                <span class="aui-badge aui-badge-{{ $indTone }} aui-tabular">
                    {{ $ind['label'] }} : <strong>{{ $ind['value'] }}</strong>
                </span>
            @endforeach
        @else
            <span class="aui-badge aui-badge-neutral aui-tabular">
                {{ __('Total') }} : <strong>{{ $defaultTotal }}</strong>
            </span>
        @endif
        @if(!empty($payload['is_truncated']))
            <span class="aui-badge aui-badge-neutral aui-tabular">
                {{ __('Affichés') }} : {{ $payload['display_limit'] ?? 50 }} / {{ $payload['total_items_count'] ?? $defaultTotal }}
            </span>
        @endif
    </div>
@endif
