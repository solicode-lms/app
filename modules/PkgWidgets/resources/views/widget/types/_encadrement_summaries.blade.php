@php
    $summaries = $payload['live_coding_summaries'] ?? [];
@endphp
@if(!empty($summaries))
    <div class="space-y-3 border-b px-3.5 py-2.5"
         style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
        @foreach($summaries as $lc)
            @php
                $isEncadrementActif = ($lc['mode'] ?? 'live_coding_n1') === 'encadrement_actif';
                $parcoursCode = $lc['parcours_code'] ?? 'N1';
                $parcoursBadge = match ($parcoursCode) {
                    'N1' => 'aui-badge-info',
                    'N2' => 'aui-badge-brand',
                    'N3' => 'aui-badge-success',
                    default => 'aui-badge-neutral',
                };
                $parcoursBarColor = match ($parcoursCode) {
                    'N1' => 'var(--aui-status-info)',
                    'N2' => 'var(--aui-brand)',
                    'N3' => 'var(--aui-status-success)',
                    default => 'var(--aui-status-neutral)',
                };
            @endphp
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex flex-wrap items-center gap-1.5 font-semibold" style="color: var(--aui-text);">
                        <span class="aui-badge {{ $parcoursBadge }}">{{ $parcoursCode }}</span>
                        <span>{{ $lc['tache_titre'] }} ({{ $lc['projet_titre'] }} · {{ $lc['groupe_nom'] }})</span>
                        @if(!empty($lc['tuto_url']))
                            <a href="{{ $lc['tuto_url'] }}" target="_blank" rel="noopener" class="aui-badge aui-badge-info">
                                <i class="fas fa-book-open"></i>{{ __('Tuto') }}
                            </a>
                        @endif
                    </div>
                    @if($isEncadrementActif)
                        <span class="aui-badge aui-badge-neutral aui-tabular">
                            {{ $lc['progression'] }}% ({{ $lc['realisees_count'] }}/{{ $lc['actives_count'] }} {{ __('validés/soumis') }})
                        </span>
                    @else
                        <span class="aui-badge {{ $lc['seuil_atteint'] ? 'aui-badge-success' : 'aui-badge-neutral' }} aui-tabular">
                            {{ $lc['progression'] }}% / {{ $lc['seuil'] }}% ({{ $lc['realisees_count'] }}/{{ $lc['actives_count'] }})
                        </span>
                    @endif
                </div>

                <div class="aui-progress">
                    <div class="aui-progress-bar"
                         role="progressbar"
                         style="width: {{ max(0, min(100, (int) $lc['progression'])) }}%; background-color: {{ $parcoursBarColor }};"></div>
                </div>

                @if($isEncadrementActif)
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @if((int) ($lc['in_live_coding_count'] ?? 0) > 0)
                            <span class="aui-badge aui-badge-brand">
                                <i class="fas fa-bolt"></i>{{ $lc['in_live_coding_count'] }} {{ __('en Live Coding') }}
                            </span>
                        @endif
                        @if((int) ($lc['in_progress_count'] ?? 0) > 0)
                            <span class="aui-badge aui-badge-info">{{ $lc['in_progress_count'] }} {{ __('en cours') }}</span>
                        @endif
                        @if((int) ($lc['paused_count'] ?? 0) > 0)
                            <span class="aui-badge aui-badge-amber">{{ $lc['paused_count'] }} {{ __('en pause') }}</span>
                        @endif
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-medium"
                             style="color: {{ $lc['seuil_atteint'] ? 'var(--aui-status-success-text)' : 'var(--aui-text-muted)' }};">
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
                            <div class="flex flex-wrap items-center gap-1.5"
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
                                <div class="inline-flex items-center gap-1">
                                    <input type="number"
                                           min="0"
                                           max="100"
                                           class="aui-input aui-input-sm w-16 text-center aui-tabular"
                                           x-model.number="seuilVal"
                                           title="{{ __('Seuil Live Coding (%)') }}"
                                           @keydown.enter.prevent="applySeuil(seuilVal)">
                                    <button type="button"
                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                            :disabled="saving"
                                            title="{{ __('Appliquer ce seuil Live Coding') }}"
                                            @click.stop.prevent="applySeuil(seuilVal)">
                                        %
                                    </button>
                                </div>
                                @if($progressionCible > 0 && empty($lc['seuil_atteint']))
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            :disabled="saving"
                                            title="{{ __('Ajuster le seuil à :p% et lancer au pourcentage actuel', ['p' => $progressionCible]) }}"
                                            @click.stop.prevent="applySeuil({{ $progressionCible }})">
                                        <i class="fas fa-bolt"></i>{{ __('Lancer à :p%', ['p' => $progressionCible]) }}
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
