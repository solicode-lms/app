<div class="card mb-0">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
    </div>
    <div class="card-body">
        @forelse($payload['items'] ?? [] as $bar)
            @php $pct = max(0, min(100, (int) ($bar['value'] ?? 0))); @endphp
            <div class="mb-2">
                <div class="d-flex justify-content-between small">
                    <span>{{ $bar['label'] ?? '—' }}</span>
                    <strong>{{ $bar['value'] ?? 0 }}</strong>
                </div>
                <div class="progress progress-xs">
                    <div class="progress-bar bg-info" style="width: {{ $pct }}%"></div>
                </div>
            </div>
        @empty
            <p class="text-muted small mb-0">{{ __('Aucune donnée graphique disponible.') }}</p>
        @endforelse
    </div>
</div>
