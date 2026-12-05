<div class="card mb-0">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            <span class="badge badge-light mr-1">{{ $payload['count'] ?? count($payload['items'] ?? []) }}</span>
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <ul class="list-group list-group-flush">
            @forelse($payload['items'] ?? [] as $row)
                <li class="list-group-item">{{ $row }}</li>
            @empty
                <li class="list-group-item text-center text-muted">{{ __('Aucune donnée.') }}</li>
            @endforelse
        </ul>
    </div>
</div>
