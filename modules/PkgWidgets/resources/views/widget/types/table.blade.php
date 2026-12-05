<div class="card mb-0">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            <span class="badge badge-light mr-1">{{ $payload['count'] ?? count($payload['rows'] ?? []) }}</span>
            @if(!empty($payload['link']))
                <a href="{{ $payload['link'] }}" class="btn btn-tool" style="color: {{ $textColor }};" title="{{ __('Voir les détails') }}">
                    <i class="fas fa-search-plus"></i>
                </a>
            @endif
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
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
                @forelse($payload['rows'] ?? [] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>
                                @if(is_array($cell))
                                    @if(($cell['type'] ?? '') === 'badge')
                                        <span class="badge" style="background-color: {{ $cell['bg'] ?? '#6c757d' }}; color: {{ $cell['color'] ?? '#ffffff' }};">
                                            {{ $cell['value'] ?? '—' }}
                                        </span>
                                    @elseif(($cell['type'] ?? '') === 'progress')
                                        @php $pct = max(0, min(100, (int) ($cell['value'] ?? 0))); @endphp
                                        <div class="progress progress-xs mb-1">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <small class="text-muted">{{ $pct }}%</small>
                                    @else
                                        {{ $cell['value'] ?? '—' }}
                                    @endif
                                @else
                                    {{ $cell }}
                                @endif
                            </td>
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
</div>
