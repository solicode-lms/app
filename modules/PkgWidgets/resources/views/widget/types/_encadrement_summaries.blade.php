@php
    $summaries = $payload['live_coding_summaries'] ?? [];
    $isMultiSummaries = count($summaries) > 1;
@endphp
@if(!empty($summaries))
    <div class="aui-widget-subbar space-y-2.5 border-b px-3.5 py-2.5">
        @if($isMultiSummaries)
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]" style="color: var(--aui-text-muted);">
                <span class="font-semibold uppercase tracking-wide">
                    <i class="fas fa-layer-group mr-1"></i>{{ __(':n encadrements actifs', ['n' => count($summaries)]) }}
                </span>
                <button type="button"
                        x-show="activeIndicatorFilter !== 'all'"
                        x-cloak
                        @click.stop="toggleIndicatorFilter('all')"
                        class="aui-btn aui-btn-soft aui-btn-xs">
                    <i class="fas fa-times"></i>{{ __('Voir tous les projets') }}
                </button>
            </div>
        @endif

        @foreach($summaries as $lc)
            @php
                $isEncadrementActif = ($lc['mode'] ?? 'live_coding_n1') === 'encadrement_actif';
                $parcoursCode = $lc['parcours_code'] ?? 'N1';
                $parcoursBadge = match ($parcoursCode) {
                    'N1' => 'aui-parcours-badge-n1',
                    'N2' => 'aui-parcours-badge-n2',
                    'N3' => 'aui-parcours-badge-n3',
                    default => 'aui-badge aui-badge-neutral',
                };
                $parcoursBarColor = match ($parcoursCode) {
                    'N1' => 'var(--aui-parcours-n1)',
                    'N2' => 'var(--aui-parcours-n2)',
                    'N3' => 'var(--aui-parcours-n3)',
                    default => 'var(--aui-status-neutral)',
                };
                $projetFilterKey = !empty($lc['projet_id']) ? ('projet_' . $lc['projet_id']) : null;
                $selectedCode = $lc['selected_statut_code'] ?? null;
                $isWaitingForLearner = empty($lc['is_running']) && !empty($lc['seuil_atteint']);
            @endphp
            <div class="space-y-2 rounded-lg border p-3 transition"
                 style="background-color: var(--aui-surface); border-color: var(--aui-border);"
                 @if($projetFilterKey && $isMultiSummaries)
                     :style="activeIndicatorFilter === @js($projetFilterKey) ? 'background-color: var(--aui-surface); border-color: var(--aui-brand); box-shadow: 0 0 0 1px var(--aui-brand);' : 'background-color: var(--aui-surface); border-color: var(--aui-border);'"
                 @endif>
                <div class="flex flex-wrap items-start justify-between gap-2 text-xs">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-1.5 font-semibold" style="color: var(--aui-text);">
                            <span class="{{ $parcoursBadge }}">{{ $parcoursCode }}</span>
                            <span>{{ $lc['tache_titre'] }}</span>
                            @if(!empty($lc['tuto_url']))
                                <a href="{{ $lc['tuto_url'] }}" target="_blank" rel="noopener" class="aui-syscolor-badge" data-syscolor="info">
                                    <i class="fas fa-book-open"></i>{{ __('Tuto') }}
                                </a>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span class="inline-flex items-center gap-1 rounded border px-1.5 py-0.5"
                                  style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-muted);">
                                <i class="fas fa-folder-open text-[10px]"></i>
                                <span>{{ $lc['projet_titre'] }}</span>
                            </span>
                            @if(!empty($lc['groupe_nom']) && $lc['groupe_nom'] !== '-')
                                <span class="aui-badge aui-badge-neutral px-1.5 py-0 text-[10px]">
                                    <i class="fas fa-users mr-1 text-[9px]"></i>{{ $lc['groupe_nom'] }}
                                </span>
                            @endif
                            @if($projetFilterKey && $isMultiSummaries)
                                <button type="button"
                                        class="aui-btn aui-btn-xs"
                                        :class="activeIndicatorFilter === @js($projetFilterKey) ? 'aui-btn-primary' : 'aui-btn-soft'"
                                        @click.stop="toggleIndicatorFilter(@js($projetFilterKey))">
                                    <i class="fas fa-filter text-[10px]"></i>
                                    <span x-text="activeIndicatorFilter === @js($projetFilterKey) ? '{{ __('Filtré') }}' : '{{ __('Filtrer ce projet') }}'"></span>
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="shrink-0">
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
                </div>

                <div class="aui-progress">
                    <div class="aui-progress-bar"
                         role="progressbar"
                         style="width: {{ max(0, min(100, (int) $lc['progression'])) }}%; background-color: {{ $parcoursBarColor }};"></div>
                </div>

                @if($isEncadrementActif)
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @if((int) ($lc['in_live_coding_count'] ?? 0) > 0)
                            <span class="aui-syscolor-badge" data-syscolor="indigo">
                                <i class="fas fa-bolt"></i>{{ $lc['in_live_coding_count'] }} {{ __('en Live Coding') }}
                            </span>
                        @endif
                        @if((int) ($lc['in_progress_count'] ?? 0) > 0)
                            <span class="aui-syscolor-badge" data-syscolor="info">{{ $lc['in_progress_count'] }} {{ __('en cours') }}</span>
                        @endif
                        @if((int) ($lc['paused_count'] ?? 0) > 0)
                            <span class="aui-syscolor-badge" data-syscolor="warning" title="{{ __('Exclus du calcul du seuil attendu') }}">
                                {{ $lc['paused_count'] }} {{ __('en pause (exclus)') }}
                            </span>
                        @endif
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-medium"
                             style="color: {{ ($lc['is_running'] || $isWaitingForLearner) ? 'var(--aui-text)' : 'var(--aui-text-muted)' }};">
                            @if(!empty($lc['is_running']) && $selectedCode === 'IN_LIVE_CODING')
                                <i class="fas fa-video mr-1"></i>{{ __('Live Coding en cours avec :nom — suivez les apprenants ci-dessous.', ['nom' => $lc['selected_apprenant_nom'] ?? 'l’apprenant']) }}
                            @elseif(!empty($lc['is_running']) && $selectedCode === 'READY_FOR_LIVE_CODING')
                                <i class="fas fa-user-check mr-1"></i>{{ __('Prêt pour Live Coding : :nom (la classe attend le démarrage / la validation).', ['nom' => $lc['selected_apprenant_nom'] ?? 'l’apprenant']) }}
                            @elseif(!empty($lc['is_running']))
                                <i class="fas fa-bolt mr-1"></i>{{ __('Live Coding actif avec :nom.', ['nom' => $lc['selected_apprenant_nom'] ?? 'l’apprenant']) }}
                            @elseif($isWaitingForLearner)
                                <i class="fas fa-user-clock mr-1"></i>{{ __('Seuil atteint : la classe attend un apprenant pour faire le Live Coding.') }}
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
                                             window.dispatchEvent(new CustomEvent('gapp:saved', { detail: { entity: 'widgetUtilisateur', channel: 'widgetUtilisateur' } }));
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
                                           title="{{ __('Modifier le seuil déclenche automatiquement le Live Coding dès qu’il est atteint') }}"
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
                                            title="{{ __('Ajuster le seuil à :p% pour déclencher automatiquement le Live Coding', ['p' => $progressionCible]) }}"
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
