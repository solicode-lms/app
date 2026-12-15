@php
    $summaries = $payload['live_coding_summaries'] ?? [];
@endphp
@if(!empty($summaries))
    <div class="px-3 py-2 bg-light border-bottom">
        @foreach($summaries as $lc)
            <div class="{{ !$loop->last ? 'mb-2' : '' }}">
                <div class="d-flex justify-content-between align-items-center small mb-1">
                    <strong>{{ $lc['tache_titre'] }} ({{ $lc['projet_titre'] }} · {{ $lc['groupe_nom'] }})</strong>
                    <span class="badge {{ $lc['seuil_atteint'] ? 'badge-success' : 'badge-secondary' }}">
                        {{ $lc['progression'] }}% / {{ $lc['seuil'] }}% ({{ $lc['realisees_count'] }}/{{ $lc['actives_count'] }})
                    </span>
                </div>
                <div class="progress progress-xs">
                    <div class="progress-bar {{ $lc['seuil_atteint'] ? 'bg-success' : 'bg-purple' }}"
                         role="progressbar"
                         style="width: {{ max(0, min(100, (int) $lc['progression'])) }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
@endif
