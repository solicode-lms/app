@php
    $summaries = $payload['live_coding_summaries'] ?? [];
@endphp
@if(!empty($summaries))
    <div class="px-3 py-2 bg-light border-bottom">
        @foreach($summaries as $lc)
            @php
                $isEncadrementActif = ($lc['mode'] ?? 'live_coding_n1') === 'encadrement_actif';
                $parcoursCode = $lc['parcours_code'] ?? 'N1';
                $parcoursBg = match ($parcoursCode) {
                    'N1' => '#17a2b8',
                    'N2' => '#6f42c1',
                    'N3' => '#28a745',
                    default => '#6c757d',
                };
            @endphp
            <div class="{{ !$loop->last ? 'mb-2' : '' }}">
                <div class="d-flex justify-content-between align-items-center small mb-1" style="gap: 0.4rem;">
                    <strong>
                        <span class="badge mr-1" style="background-color: {{ $parcoursBg }}; color: #ffffff;">{{ $parcoursCode }}</span>
                        {{ $lc['tache_titre'] }} ({{ $lc['projet_titre'] }} · {{ $lc['groupe_nom'] }})
                        @if(!empty($lc['tuto_url']))
                            <a href="{{ $lc['tuto_url'] }}" target="_blank" rel="noopener" class="badge badge-info ml-1">
                                <i class="fas fa-book-open mr-1"></i>{{ __('Tuto') }}
                            </a>
                        @endif
                    </strong>
                    @if($isEncadrementActif)
                        <span class="badge badge-secondary">
                            {{ $lc['progression'] }}% ({{ $lc['realisees_count'] }}/{{ $lc['actives_count'] }} {{ __('validés/soumis') }})
                        </span>
                    @else
                        <span class="badge {{ $lc['seuil_atteint'] ? 'badge-success' : 'badge-secondary' }}">
                            {{ $lc['progression'] }}% / {{ $lc['seuil'] }}% ({{ $lc['realisees_count'] }}/{{ $lc['actives_count'] }})
                        </span>
                    @endif
                </div>
                <div class="progress progress-xs mb-1">
                    <div class="progress-bar {{ $lc['seuil_atteint'] ? 'bg-success' : 'bg-purple' }}"
                         role="progressbar"
                         style="width: {{ max(0, min(100, (int) $lc['progression'])) }}%"></div>
                </div>
                @if($isEncadrementActif)
                    <div class="d-flex flex-wrap align-items-center small" style="gap: 4px;">
                        @if((int) ($lc['in_live_coding_count'] ?? 0) > 0)
                            <span class="badge" style="background-color: #6f42c1; color: #ffffff;">
                                <i class="fas fa-bolt mr-1"></i>{{ $lc['in_live_coding_count'] }} {{ __('en Live Coding') }}
                            </span>
                        @endif
                        @if((int) ($lc['in_progress_count'] ?? 0) > 0)
                            <span class="badge badge-primary">{{ $lc['in_progress_count'] }} {{ __('en cours') }}</span>
                        @endif
                        @if((int) ($lc['paused_count'] ?? 0) > 0)
                            <span class="badge badge-warning">{{ $lc['paused_count'] }} {{ __('en pause') }}</span>
                        @endif
                    </div>
                @else
                    <div class="small {{ $lc['seuil_atteint'] ? 'text-success font-weight-bold' : 'text-muted' }}">
                        @if($lc['seuil_atteint'])
                            <i class="fas fa-check-circle mr-1"></i>{{ __('Seuil atteint ! Choisissez un apprenant pour lancer le Live Coding tutoriel.') }}
                        @else
                            <i class="fas fa-hourglass-half mr-1"></i>{{ __('Encore :n apprenant(s) pour atteindre le seuil Live Coding (:s%).', ['n' => $lc['manquants_pour_seuil'] ?? 0, 's' => $lc['seuil']]) }}
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
