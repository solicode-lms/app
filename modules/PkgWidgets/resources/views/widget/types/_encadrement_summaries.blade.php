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
                            @if(!empty($lc['consult_class_url']))
                                <a href="{{ $lc['consult_class_url'] }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="aui-syscolor-badge"
                                   data-syscolor="primary"
                                   title="{{ __('Consulter les réalisations de toute la classe pour cette tâche') }}">
                                    <i class="fas fa-users"></i>{{ __('Consulter la classe') }}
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
                                <div class="flex flex-wrap items-center gap-2">
                                    <span>
                                        <i class="fas fa-user-check mr-1"></i>{{ __('Prêt pour Live Coding : :nom (la classe attend le démarrage / la validation).', ['nom' => $lc['selected_apprenant_nom'] ?? 'l’apprenant']) }}
                                    </span>
                                    @php
                                        $alertDelayMin = (int) ($lc['live_coding_alert_delay_minutes'] ?? 5);
                                    @endphp
                                    @if(!empty($lc['live_coding_alert_sent_at']))
                                        <span class="aui-syscolor-badge"
                                              data-syscolor="danger"
                                              data-lc-alert-status="sent"
                                              title="{{ __('Le formateur a été notifié car l’apprenant n’a pas lancé le Live Coding après :min min.', ['min' => $alertDelayMin]) }}">
                                            <i class="fas fa-bell"></i>{{ __('Notification formateur envoyée (> :min min)', ['min' => $alertDelayMin]) }}
                                        </span>
                                    @elseif(isset($lc['live_coding_alert_remaining_seconds']) && $lc['live_coding_alert_remaining_seconds'] !== null)
                                        @php
                                            $remSec = max(0, (int) $lc['live_coding_alert_remaining_seconds']);
                                            $initMin = str_pad((string) intdiv($remSec, 60), 2, '0', STR_PAD_LEFT);
                                            $initSec = str_pad((string) ($remSec % 60), 2, '0', STR_PAD_LEFT);
                                        @endphp
                                        <span class="aui-syscolor-badge aui-tabular"
                                              data-syscolor="warning"
                                              data-lc-alert-countdown="1"
                                              data-lc-alert-remaining-seconds="{{ $remSec }}"
                                              @if(!empty($lc['live_coding_alert_deadline_iso'])) data-lc-alert-deadline="{{ $lc['live_coding_alert_deadline_iso'] }}" @endif
                                              title="{{ __('Temps restant avant l’envoi de la notification au formateur si l’apprenant n’a pas lancé le Live Coding') }}"
                                              x-data="{
                                                  remaining: {{ $remSec }},
                                                  targetMs: Date.now() + ({{ $remSec }} * 1000),
                                                  timerId: null,
                                                  refreshDispatched: false,
                                                  isPreview: {{ !empty($isPreviewMode) ? 'true' : 'false' }},
                                                  get formatted() {
                                                      const s = Math.max(0, Math.floor(this.remaining));
                                                      const mm = String(Math.floor(s / 60)).padStart(2, '0');
                                                      const ss = String(s % 60).padStart(2, '0');
                                                      return mm + ':' + ss;
                                                  },
                                                  init() {
                                                      if (this.remaining <= 0) {
                                                          this.triggerAlertRefresh();
                                                          return;
                                                      }
                                                      this.timerId = window.setInterval(() => {
                                                          if (!this.$el.isConnected) {
                                                              this.stop();
                                                              return;
                                                          }
                                                          const next = Math.max(0, Math.ceil((this.targetMs - Date.now()) / 1000));
                                                          this.remaining = next;
                                                          if (next <= 0) {
                                                              this.stop();
                                                              this.triggerAlertRefresh();
                                                          }
                                                      }, 1000);
                                                  },
                                                  stop() {
                                                      if (this.timerId) {
                                                          window.clearInterval(this.timerId);
                                                          this.timerId = null;
                                                      }
                                                  },
                                                  triggerAlertRefresh() {
                                                      if (this.isPreview || this.refreshDispatched) return;
                                                      this.refreshDispatched = true;
                                                      window.dispatchEvent(new CustomEvent('gapp-widget-stats-refresh'));
                                                  },
                                                  destroy() {
                                                      this.stop();
                                                  }
                                              }">
                                            <i class="fas fa-hourglass-half"></i>
                                            <span x-text="remaining > 0 ? ('{{ __('Notif. formateur dans') }} ' + formatted) : '{{ __('Envoi notification formateur...') }}'">{{ __('Notif. formateur dans') }} {{ $initMin }}:{{ $initSec }}</span>
                                        </span>
                                    @endif
                                </div>
                            @elseif(!empty($lc['is_running']))
                                <i class="fas fa-bolt mr-1"></i>{{ __('Live Coding actif avec :nom.', ['nom' => $lc['selected_apprenant_nom'] ?? 'l’apprenant']) }}
                            @elseif($isWaitingForLearner)
                                <i class="fas fa-user-clock mr-1"></i>{{ __('Seuil atteint : la classe attend un apprenant pour faire le Live Coding.') }}
                            @else
                                <i class="fas fa-hourglass-half mr-1"></i>{{ __('Encore :n apprenant(s) pour atteindre le seuil Live Coding (:s%).', ['n' => $lc['manquants_pour_seuil'] ?? 0, 's' => $lc['seuil']]) }}
                            @endif
                        </div>

                        @if(empty($isPreviewMode) && empty($lc['is_running']) && !empty($lc['seuil_update_url']))
                            @php
                                $seuilUpdateUrl = (string) $lc['seuil_update_url'];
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

                    @if(empty($isPreviewMode) && empty($lc['is_running']) && !empty($lc['is_live_coding_task']) && !empty($lc['live_coding_action_url']))
                        @php
                            $lcActionUrl = (string) $lc['live_coding_action_url'];
                            $scheduledHhmm = (string) ($lc['date_live_coding_planifiee_hhmm'] ?? '');
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-2"
                             style="border-color: var(--aui-border);"
                             data-lc-action-url="{{ $lcActionUrl }}"
                             x-data="{
                                 hhmm: @js($scheduledHhmm !== '' ? $scheduledHhmm : now()->format('H:i')),
                                 hasSchedule: {{ $scheduledHhmm !== '' ? 'true' : 'false' }},
                                 busy: false,
                                 postAction(payload) {
                                     if (this.busy) return;
                                     this.busy = true;
                                     fetch(this.$root.dataset.lcActionUrl || '', {
                                         method: 'POST',
                                         credentials: 'same-origin',
                                         headers: {
                                             'Accept': 'application/json',
                                             'Content-Type': 'application/json',
                                             'X-Requested-With': 'XMLHttpRequest',
                                             'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                                         },
                                         body: JSON.stringify(payload)
                                     })
                                     .then(async (r) => {
                                         const d = await r.json().catch(() => ({}));
                                         if (!r.ok) {
                                             throw new Error(d.message || 'Erreur');
                                         }
                                         return d;
                                     })
                                     .then((d) => {
                                         if (d.date_live_coding_planifiee_hhmm !== undefined) {
                                             this.hasSchedule = Boolean(d.date_live_coding_planifiee_hhmm);
                                             if (d.date_live_coding_planifiee_hhmm) {
                                                 this.hhmm = d.date_live_coding_planifiee_hhmm;
                                             }
                                         }
                                         if (window.GappUI?.Notifier && d.message) {
                                             window.GappUI.Notifier.success(d.message);
                                         }
                                         window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                                         window.dispatchEvent(new CustomEvent('gapp:saved', { detail: { entity: 'widgetUtilisateur', channel: 'widgetUtilisateur' } }));
                                     })
                                     .catch((e) => {
                                         if (window.GappUI?.Notifier) {
                                             window.GappUI.Notifier.error(e.message || 'Erreur');
                                         }
                                     })
                                     .finally(() => { this.busy = false; });
                                 }
                             }">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                <label class="font-medium" style="color: var(--aui-text-muted);">
                                    <i class="far fa-clock mr-1"></i>{{ __('Passage auto à') }}
                                </label>
                                <input type="time"
                                       class="aui-input aui-input-sm w-24 aui-tabular"
                                       x-model="hhmm"
                                       title="{{ __('Heure et minute de passage automatique en Live Coding') }}">
                                <button type="button"
                                        class="aui-btn aui-btn-soft aui-btn-xs"
                                        :disabled="busy || !hhmm"
                                        @click.stop.prevent="postAction({ heure_minute: hhmm })">
                                    <i class="fas fa-calendar-check"></i>{{ __('Planifier') }}
                                </button>
                                <button type="button"
                                        x-show="hasSchedule"
                                        x-cloak
                                        class="aui-btn aui-btn-ghost aui-btn-xs"
                                        :disabled="busy"
                                        title="{{ __('Annuler l’heure planifiée') }}"
                                        @click.stop.prevent="postAction({ clear_schedule: true })">
                                    <i class="fas fa-times"></i>
                                </button>
                                @if($scheduledHhmm !== '')
                                    <span class="aui-syscolor-badge" data-syscolor="indigo">
                                        <i class="fas fa-clock"></i>{{ __('Planifié : :h', ['h' => $scheduledHhmm]) }}
                                    </span>
                                @endif
                            </div>

                            @if($isWaitingForLearner || ($lc['actives_count'] ?? 0) > 0)
                                <button type="button"
                                        class="aui-btn aui-btn-primary aui-btn-xs"
                                        :disabled="busy"
                                        title="{{ __('Choisir automatiquement un apprenant et lancer le Live Coding') }}"
                                        @click.stop.prevent="postAction({ lancer_maintenant: true })">
                                    <i class="fas fa-play"></i>{{ __('Lancer Live Coding') }}
                                </button>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
@endif
