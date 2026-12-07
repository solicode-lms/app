@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
@endphp
<div class="card mb-0" x-data="{ showHelp: false }">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            @if($canRenderData)
                <span class="badge badge-light mr-1">{{ $payload['count'] ?? count($payload['rows'] ?? []) }}</span>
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
        <div class="card-body p-0 table-responsive">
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
                    @forelse($payload['rows'] ?? [] as $rowIndex => $row)
                        @php $rowClass = $payload['row_classes'][$rowIndex] ?? ''; @endphp
                        <tr @if($rowClass) class="{{ $rowClass }}" @endif>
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
        @if(!empty($payload['link']))
            <div class="card-footer py-2 clearfix">
                <a href="{{ $payload['link'] }}" class="small text-info font-weight-bold">
                    {{ __('Voir les détails') }} <i class="fas fa-arrow-circle-right ml-1"></i>
                </a>
            </div>
        @endif
    @endif
</div>
