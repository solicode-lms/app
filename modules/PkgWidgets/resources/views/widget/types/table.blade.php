@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $rowsList = $payload['rows'] ?? [];
    $rowsCount = count($rowsList);
    $canExpand = $canRenderData && $rowsCount > 0;
    $hasFilterInput = $canRenderData && $rowsCount > 6;
@endphp
<div class="card mb-0" x-data="{ showHelp: false, expanded: false, widgetQuery: '' }">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            @if($canRenderData)
                <span class="badge badge-light mr-1">{{ $payload['count'] ?? $rowsCount }}</span>
            @endif
            @if($canExpand)
                <button type="button"
                        class="btn btn-tool"
                        style="color: {{ $textColor }};"
                        :title="expanded ? '{{ __('Réduire') }}' : '{{ __('Agrandir') }}'"
                        @click.stop="expanded = !expanded">
                    <i class="fas" :class="expanded ? 'fa-compress-alt' : 'fa-expand-alt'"></i>
                </button>
            @endif
            @include('PkgWidgets::widget.types._data_literacy_header')
            @if(!empty($payload['link']) && $canRenderData)
                <a href="{{ $payload['link'] }}" class="btn btn-tool" style="color: {{ $textColor }};" title="{{ __('Voir les détails') }}">
                    <i class="fas fa-search-plus"></i>
                </a>
            @endif
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    @include('PkgWidgets::widget.types._etat_notice')
    @if($canRenderData)
        @if($hasFilterInput)
            <div class="px-2 py-1 border-bottom bg-light">
                <div class="input-group input-group-xs">
                    <input type="text"
                           class="form-control form-control-sm"
                           data-widget-filter-input="1"
                           x-model="widgetQuery"
                           placeholder="{{ __('Filtrer dans ce widget...') }}">
                    <div class="input-group-append" x-show="widgetQuery.length > 0" x-cloak>
                        <button type="button" class="btn btn-sm btn-default" @click="widgetQuery = ''">
                            <i class="fas fa-times text-muted"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endif
        <div class="card-body p-0 table-responsive gapp-widget-scroll-body" :class="{ 'is-expanded': expanded }">
            <table class="table table-sm table-bordered mb-0">
                @if(!empty($payload['columns']))
                    <thead>
                        <tr>
                            @foreach($payload['columns'] as $column)
                                <th>{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                @endif
                <tbody>
                    @forelse($rowsList as $rowIndex => $row)
                        @php $rowClass = $payload['row_classes'][$rowIndex] ?? ''; @endphp
                        <tr @if($rowClass) class="{{ $rowClass }}" @endif
                            x-show="!widgetQuery || $el.textContent.toLowerCase().includes(widgetQuery.trim().toLowerCase())">
                            @foreach($row as $cell)
                                <td>@include('PkgWidgets::widget.types._cell', ['cell' => $cell])</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ max(1, count($payload['columns'] ?? [1])) }}" class="text-center text-muted py-3">
                                {{ __('Aucune donnée à afficher.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(!empty($payload['is_truncated']) || !empty($payload['link']))
            <div class="card-footer py-2 d-flex justify-content-between align-items-center small">
                <span class="text-muted">
                    @if(!empty($payload['is_truncated']))
                        {{ __('Affichage limité aux :limit premiers sur :total.', ['limit' => $payload['display_limit'] ?? 50, 'total' => $payload['total_items_count'] ?? $rowsCount]) }}
                    @endif
                </span>
                @if(!empty($payload['link']))
                    <a href="{{ $payload['link'] }}" class="text-info font-weight-bold ml-auto">
                        {{ __('Voir tout') }} <i class="fas fa-arrow-circle-right ml-1"></i>
                    </a>
                @endif
            </div>
        @endif
    @endif
</div>
