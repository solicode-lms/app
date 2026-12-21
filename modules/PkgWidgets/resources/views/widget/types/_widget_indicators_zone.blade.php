@if(!empty($payload['body_top_view']))
    @includeIf($payload['body_top_view'])
@else
    @php
        $defaultTotal = $payload['count'] ?? ($itemsCount ?? ($rowsCount ?? 0));
        $indicatorsList = is_array($payload['indicators'] ?? null) ? $payload['indicators'] : [];
    @endphp
    <div class="px-2 py-1 bg-light border-bottom d-flex flex-wrap align-items-center" style="gap: 4px;">
        @if(!empty($indicatorsList))
            @foreach($indicatorsList as $ind)
                <span class="badge"
                      style="background-color: {{ $ind['bg'] ?? '#6c757d' }}; color: {{ $ind['color'] ?? '#ffffff' }};">
                    {{ $ind['label'] }} : <strong>{{ $ind['value'] }}</strong>
                </span>
            @endforeach
        @else
            <span class="badge badge-light border">
                {{ __('Total') }} : <strong>{{ $defaultTotal }}</strong>
            </span>
        @endif
        @if(!empty($payload['is_truncated']))
            <span class="badge badge-secondary">
                {{ __('Affichés') }} : {{ $payload['display_limit'] ?? 50 }} / {{ $payload['total_items_count'] ?? $defaultTotal }}
            </span>
        @endif
    </div>
@endif
