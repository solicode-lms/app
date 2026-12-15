@php
    $summaries = $payload['live_coding_summaries'] ?? [];
@endphp
@if(!empty($summaries))
    <div class="px-3 py-2 bg-light border-bottom">
        @foreach($summaries as $lc)
            <div class="{{ !$loop->last ? 'mb-2' : '' }}">
                <div class="d-flex justify-content-between align-items-center small mb-1">
                    <strong>
                        {{ $lc['tache_titre'] }} ({{ $lc['projet_titre'] }} · {{ $lc['groupe_nom'] }})
                        @if(!empty($lc['tuto_url']))
                            <a href="{{ $lc['tuto_url'] }}" target="_blank" rel="noopener" class="badge badge-info ml-1">
                                <i class="fas fa-book-open mr-1"></i>{{ __('Tuto') }}
                            </a>
                        @endif
                    </strong>
                    <span class="badge {{ $lc['seuil_atteint'] ? 'badge-success' : 'badge-secondary' }}">
                        {{ $lc['progression'] }}% / {{ $lc['seuil'] }}% ({{ $lc['realisees_count'] }}/{{ $lc['actives_count'] }})
                    </span>
                </div>
                <div class="progress progress-xs mb-1">
                    <div class="progress-bar {{ $lc['seuil_atteint'] ? 'bg-success' : 'bg-purple' }}"
                         role="progressbar"
                         style="width: {{ max(0, min(100, (int) $lc['progression'])) }}%"></div>
                </div>
                <div class="small {{ $lc['seuil_atteint'] ? 'text-success font-weight-bold' : 'text-muted' }}">
                    @if($lc['seuil_atteint'])
                        <i class="fas fa-check-circle mr-1"></i>{{ __('Seuil atteint ! Choisissez un apprenant pour lancer le Live Coding tutoriel.') }}
                    @else
                        <i class="fas fa-hourglass-half mr-1"></i>{{ __('Encore :n apprenant(s) pour atteindre le seuil Live Coding (:s%).', ['n' => $lc['manquants_pour_seuil'] ?? 0, 's' => $lc['seuil']]) }}
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
