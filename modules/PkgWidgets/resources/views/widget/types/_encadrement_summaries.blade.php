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
                    <div class="progress-bar"
                         role="progressbar"
                         style="width: {{ max(0, min(100, (int) $lc['progression'])) }}%; background-color: {{ $parcoursBg }};"></div>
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
                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.4rem;">
                        <div class="small {{ $lc['seuil_atteint'] ? 'text-success font-weight-bold' : 'text-muted' }}">
                            @if($lc['seuil_atteint'])
                                <i class="fas fa-check-circle mr-1"></i>{{ __('Seuil atteint ! Choisissez un apprenant pour lancer le Live Coding tutoriel.') }}
                            @else
                                <i class="fas fa-hourglass-half mr-1"></i>{{ __('Encore :n apprenant(s) pour atteindre le seuil Live Coding (:s%).', ['n' => $lc['manquants_pour_seuil'] ?? 0, 's' => $lc['seuil']]) }}
                            @endif
                        </div>
                        @if(empty($isPreviewMode) && empty($lc['is_running']) && !empty($lc['tache_affectation_id']) && \Illuminate\Support\Facades\Route::has('tacheAffectations.updateSeuilLiveCoding'))
                            @php
                                $seuilUpdateUrl = route('tacheAffectations.updateSeuilLiveCoding', ['id' => $lc['tache_affectation_id']]);
                                $progressionCible = (int) ($lc['progression_seuil_cible'] ?? $lc['progression']);
                            @endphp
                            <div class="d-flex flex-wrap align-items-center"
                                 style="gap: 4px;"
                                 data-seuil-url="{{ $seuilUpdateUrl }}"
                                 x-data="{
                                     seuilVal: {{ (int) $lc['seuil'] }},
                                     saving: false,
                                     applySeuil(targetVal) {
                                         const nextSeuil = Math.max(0, Math.min(100, Number(targetVal)));
                                         if (Number.isNaN(nextSeuil) || this.saving) return;
                                         this.saving = true;
                                         this.seuilVal = nextSeuil;
                                         fetch(this.$root.dataset.seuilUrl || '', {
                                             method: 'POST',
                                             credentials: 'same-origin',
                                             headers: {
                                                 'Accept': 'application/json',
                                                 'Content-Type': 'application/json',
                                                 'X-Requested-With': 'XMLHttpRequest',
                                                 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                                             },
                                             body: JSON.stringify({ seuil_live_coding: nextSeuil })
                                         })
                                         .then(async (r) => { const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(d.message || 'Erreur'); return d; })
                                         .then((d) => {
                                             if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                                             window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                                         })
                                         .catch((e) => {
                                             if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                                         })
                                         .finally(() => { this.saving = false; });
                                     }
                                 }">
                                <div class="input-group input-group-xs" style="width: 112px;">
                                    <input type="number"
                                           min="0"
                                           max="100"
                                           class="form-control form-control-sm py-0 px-1 text-center"
                                           style="height: 22px; font-size: 0.75rem;"
                                           x-model.number="seuilVal"
                                           title="{{ __('Seuil Live Coding (%)') }}"
                                           @keydown.enter.prevent="applySeuil(seuilVal)">
                                    <div class="input-group-append">
                                        <button type="button"
                                                class="btn btn-xs btn-outline-primary py-0 px-2"
                                                style="height: 22px; font-size: 0.72rem;"
                                                :disabled="saving"
                                                title="{{ __('Appliquer ce seuil Live Coding') }}"
                                                @click.stop.prevent="applySeuil(seuilVal)">
                                            %
                                        </button>
                                    </div>
                                </div>
                                @if($progressionCible > 0 && empty($lc['seuil_atteint']))
                                    <button type="button"
                                            class="btn btn-xs btn-success py-0 px-2"
                                            style="height: 22px; font-size: 0.72rem;"
                                            :disabled="saving"
                                            title="{{ __('Ajuster le seuil à :p% et lancer au pourcentage actuel', ['p' => $progressionCible]) }}"
                                            @click.stop.prevent="applySeuil({{ $progressionCible }})">
                                        <i class="fas fa-bolt mr-1"></i>{{ __('Lancer à :p%', ['p' => $progressionCible]) }}
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
