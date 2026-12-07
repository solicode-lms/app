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
                <span class="badge badge-light mr-1">{{ $payload['count'] ?? count($payload['items'] ?? []) }}</span>
            @endif
            @include('PkgWidgets::widget.types._data_literacy_header')
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    @include('PkgWidgets::widget.types._etat_notice')
    @if($canRenderData)
        <div class="card-body p-0">
            <ul class="list-group list-group-flush">
                @forelse($payload['items'] ?? [] as $row)
                    <li class="list-group-item">
                        @if(is_array($row) && array_key_exists('text', $row))
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    @if(!empty($row['badge']))
                                        <span class="badge {{ $row['badge_class'] ?? 'badge-info' }} mr-1">{{ $row['badge'] }}</span>
                                    @endif
                                    <span>{{ $row['text'] }}</span>
                                </div>
                                @if(!empty($row['action']))
                                    <div>@include('PkgWidgets::widget.types._cell', ['cell' => $row['action']])</div>
                                @endif
                            </div>
                        @else
                            @include('PkgWidgets::widget.types._cell', ['cell' => $row])
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted">{{ __('Aucune donnée.') }}</li>
                @endforelse
            </ul>
        </div>
    @endif
</div>
