{{-- ZONE 3 : Panneau Droit Split Unifié (identique depuis toutes les vues : Avatars, Cadres, Liste et tous les onglets) --}}
<aside id="console-right-panel"
       class="flex flex-col gap-3 lg:sticky lg:top-14 lg:col-span-4 lg:self-start"
       x-show="isRightPanelVisible()"
       x-cloak>
    <template x-if="selectedStudent()">
        <section id="console-student-tasks-panel" class="aui-card flex flex-col overflow-visible">

            {{-- En-tête : Identité & bouton Fermer --}}
            <div class="flex items-center justify-between gap-2 border-b px-3 py-2"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="flex min-w-0 flex-1 items-center gap-2 text-xs font-semibold">
                    <i class="fas fa-user-graduate shrink-0" style="color: var(--aui-brand);"></i>
                    <span class="truncate" style="color: var(--aui-text);" x-text="selectedStudent().apprenant_nom"></span>
                    <span class="aui-badge aui-badge-brand aui-tabular shrink-0"
                          x-show="rightPanelTab === 'tasks'"
                          x-text="selectedStudentContextLabel() + ' (' + selectedStudentTasks().length + ')'"></span>
                    <span class="aui-badge aui-badge-info aui-tabular shrink-0"
                          x-show="rightPanelTab === 'competences' && activeStudentCompetences()"
                          x-text="(activeStudentCompetences()?.summary?.total || 0) + ' comp.'"></span>
                </div>

                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-icon-sm aui-tooltip shrink-0"
                        @click="clearSelectedStudent()"
                        data-aui-tooltip="{{ __('Fermer (Échap)') }}"
                        aria-label="{{ __('Fermer') }}">
                    <i class="fas fa-times text-[11px]"></i>
                </button>
            </div>

            {{-- Carte d'identité unifiée + Anneau SVG + Bascule Présent/Absent + Onglets Tâches | Compétences --}}
            <div class="space-y-2.5 border-b px-3 py-2.5 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                <div class="flex items-center gap-2.5">
                    <div class="aui-seat-avatar-wrap">
                        <svg viewBox="0 0 44 44" class="h-10 w-10 -rotate-90" aria-hidden="true">
                            <circle cx="22" cy="22" r="19"
                                    fill="none"
                                    stroke="var(--aui-border)"
                                    stroke-width="2.25"
                                    opacity="0.35" />
                            <circle cx="22" cy="22" r="19"
                                    fill="none"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    :stroke="avatarRingStroke(selectedStudent(), 'activite')"
                                    :stroke-dasharray="avatarRingDasharray(selectedStudent())" />
                        </svg>
                        <div class="absolute inset-[3.5px] flex items-center justify-center overflow-hidden rounded-full text-[11px] font-bold"
                             :class="avatarInnerToneClass(selectedStudent())">
                            <template x-if="selectedStudent().avatar_url">
                                <img :src="selectedStudent().avatar_url"
                                     :alt="selectedStudent().apprenant_nom || 'Apprenant'"
                                     class="h-full w-full object-cover"
                                     x-on:error="$el.style.display='none'; if ($el.nextElementSibling) $el.nextElementSibling.style.display='inline-flex';">
                            </template>
                            <span class="inline-flex h-full w-full items-center justify-center"
                                  :style="selectedStudent().avatar_url ? 'display: none;' : ''"
                                  x-text="selectedStudent().avatar_initials || 'AP'"></span>
                        </div>
                        <span class="aui-avatar-activity-dot"
                              :style="activityDotStyle(selectedStudent())">
                            <i :class="activityDotIcon(selectedStudent())"></i>
                        </span>
                        <template x-if="selectedStudent().has_raised_hand">
                            <span class="aui-avatar-hand-badge">
                                <i class="fas fa-hand-paper"></i>
                            </span>
                        </template>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate font-semibold" style="color: var(--aui-text);" x-text="selectedStudent().apprenant_nom"></span>

                            {{-- Bascule Présent ↔ Absent en 1 clic si séance ouverte aujourd'hui --}}
                            <template x-if="selectedStudent().presence_toggle_url">
                                <button type="button"
                                        class="aui-btn aui-btn-xs aui-tooltip shrink-0"
                                        :class="selectedStudent().presence_is_present ? 'aui-btn-success-soft' : 'aui-btn-danger-soft'"
                                        :disabled="networkOffline || isActionBusy('rp-presence-' + selectedStudent().apprenant_id)"
                                        :data-aui-tooltip="selectedStudent().presence_is_present ? '{{ __('Marquer absent sur la séance ouverte') }}' : '{{ __('Marquer présent sur la séance ouverte') }}'"
                                        @click="toggleStudentPresence(selectedStudent())">
                                    <i class="fas" :class="isActionBusy('rp-presence-' + selectedStudent().apprenant_id) ? 'fa-spinner fa-spin' : (selectedStudent().presence_is_present ? 'fa-user-check' : 'fa-user-slash')"></i>
                                    <span x-text="selectedStudent().presence_is_present ? '{{ __('Présent') }}' : '{{ __('Absent') }}'"></span>
                                </button>
                            </template>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-1">
                            <template x-if="selectedStudent().parcours_code">
                                <span :class="parcoursBadgeClass(selectedStudent().parcours_code)"
                                      x-text="parcoursPalierLabel(selectedStudent().parcours_code)"></span>
                            </template>
                            <span class="aui-badge aui-badge-neutral" x-text="statutLabel(selectedStudent())"></span>
                            <template x-if="selectedStudent().groupe_nom">
                                <span class="truncate text-[11px]" style="color: var(--aui-text-muted);" x-text="selectedStudent().groupe_nom"></span>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Onglets unifiés du Détail : Tâches (N) | Compétences --}}
                <div class="aui-segmented w-full" role="tablist" aria-label="{{ __('Sections du détail apprenant') }}">
                    <button type="button"
                            role="tab"
                            class="aui-segmented-btn flex-1 justify-center"
                            :class="{ 'is-active': rightPanelTab === 'tasks' }"
                            :aria-selected="rightPanelTab === 'tasks'"
                            @click="setRightPanelTab('tasks')">
                        <i class="fas fa-tasks"></i>
                        <span>{{ __('Tâches') }}</span>
                        <span class="aui-badge aui-badge-neutral aui-tabular" x-text="selectedStudent().counts?.all || 0"></span>
                    </button>
                    <button type="button"
                            role="tab"
                            class="aui-segmented-btn flex-1 justify-center"
                            :class="{ 'is-active': rightPanelTab === 'competences' }"
                            :aria-selected="rightPanelTab === 'competences'"
                            @click="setRightPanelTab('competences')">
                        <i class="fas fa-award"></i>
                        <span>{{ __('Compétences') }}</span>
                    </button>
                </div>

                {{-- Sous-filtres Tâches (uniquement dans l'onglet Tâches et si >= 2 catégories) --}}
                <div class="flex flex-wrap items-center gap-1" x-show="rightPanelTab === 'tasks' && selectedStudentContextTabs().length > 1">
                    <template x-for="ctx in selectedStudentContextTabs()" :key="'sctx-' + ctx.key">
                        <button type="button"
                                class="aui-stat-pill"
                                :class="{ 'is-active': resolvedStudentTaskContext() === ctx.key }"
                                @click="studentTaskContextOverride = ctx.key">
                            <i :class="ctx.icon + ' text-[10px]'" :style="ctx.iconStyle || {}"></i>
                            <span x-text="ctx.label"></span>
                            <span class="aui-tabular font-semibold opacity-80" x-text="'(' + ctx.count + ')'"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- CONTENU ONGLET 1 : Liste des tâches dédupliquées --}}
            <div class="space-y-2 p-3 text-xs" x-show="rightPanelTab === 'tasks'">
                <template x-if="selectedStudentTasks().length === 0">
                    <div class="rounded-lg border border-dashed px-3 py-6 text-center text-xs"
                         style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                        {{ __('Aucune tâche dans ce contexte pour cet apprenant.') }}
                    </div>
                </template>

                <template x-for="task in selectedStudentTasks()" :key="task.key">
                    <article class="space-y-2 rounded-lg border p-2.5 transition"
                             :class="task.is_aide || task.has_raised_hand ? 'aui-seat--raised' : (task.is_presenter ? 'aui-seat--presenter' : (task.is_multiple ? 'aui-seat--warning' : ''))"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold leading-snug whitespace-normal break-words" style="color: var(--aui-text);">
                                    <template x-if="task.tache_ordre !== null && task.tache_ordre !== undefined">
                                        <span class="aui-tabular mr-1 font-bold" style="color: var(--aui-brand);" x-text="'#' + task.tache_ordre"></span>
                                    </template>
                                    <span x-text="task.tache_titre"></span>
                                </div>
                                <template x-if="showProjectOnTasks() && cleanProjectLabel(task.projet_titre)">
                                    <div class="mt-0.5 text-[11px] font-normal" style="color: var(--aui-text-muted);">
                                        <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                        <span x-text="cleanProjectLabel(task.projet_titre)"></span>
                                    </div>
                                </template>
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    <template x-if="task.is_aide || task.has_raised_hand">
                                        <span class="aui-badge aui-badge-danger">
                                            <i class="fas fa-hand-paper text-[9px]"></i>
                                            <span x-text="task.aide_source || 'Besoin d\'aide'"></span>
                                        </span>
                                    </template>
                                    <template x-if="!task.is_aide && task.is_multiple">
                                        <span class="aui-badge aui-badge-amber">{{ __('Doublon') }}</span>
                                    </template>
                                    <template x-if="!task.is_aide && !task.is_multiple && task.is_en_cours">
                                        <span class="aui-badge aui-badge-success">{{ __('En cours') }}</span>
                                    </template>
                                    <template x-if="task.is_encadrement">
                                        <span class="aui-badge aui-badge-brand"
                                              x-text="task.is_presenter ? '{{ __('Live Coding') }}' : '{{ __('En tutorat') }}'"></span>
                                    </template>
                                    <template x-if="!task.is_aide && !task.is_en_cours && !task.is_validation && task.etat_nom">
                                        <span class="aui-badge aui-badge-neutral" x-text="task.etat_nom"></span>
                                    </template>
                                    <template x-if="task.is_validation">
                                        <span class="aui-badge aui-badge-info"
                                              x-text="task.etat_nom || '{{ __('À valider') }}'"></span>
                                    </template>
                                    <template x-if="task.is_validation && task.has_live_coding && !task.is_encadrement">
                                        <span class="aui-badge aui-badge-brand">{{ __('Live Coding') }}</span>
                                    </template>
                                    <template x-if="task.parcours_code">
                                        <span :class="parcoursBadgeClass(task.parcours_code)" x-text="parcoursPalierLabel(task.parcours_code)"></span>
                                    </template>
                                    <template x-if="task.is_validation && Number(task.pairs_eligibles_count || 0) > 0">
                                        <span class="aui-badge aui-badge-success aui-tabular"
                                              x-text="'Pairs : ' + task.pairs_eligibles_count"></span>
                                    </template>
                                    <template x-if="task.is_validation && task.is_over_48h">
                                        <span class="aui-badge aui-badge-danger">&gt; 48h</span>
                                    </template>
                                </div>
                            </div>

                            {{-- Action universelle : Éditer (inclut déjà la discussion sur la tâche) --}}
                            <div class="inline-flex shrink-0 items-center gap-1">
                                <template x-if="task.actions?.can_edit && task.actions?.realisation_tache_id">
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm aui-tooltip"
                                            @click="openEditRealisationTache(task.actions.realisation_tache_id)"
                                            data-aui-tooltip="{{ __('Éditer et discuter sur cette tâche') }}"
                                            aria-label="{{ __('Éditer') }}">
                                        <i class="fas fa-pen text-[11px]"></i>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Actions métier strictement logiques et fusionnées selon l'état exact de CETTE tâche --}}
                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5"
                             x-show="((task.is_aide || task.has_raised_hand) && (task.actions?.marquer_traite_url || task.actions?.en_cours_url || task.actions?.suivis_full_url))
                                 || task.actions?.pause_url
                                 || task.actions?.autoriser_parallele_url
                                 || (task.is_encadrement && (task.actions?.choisir_lc_url || task.actions?.valider_lc_url || task.actions?.non_valide_url))
                                 || (task.is_validation && task.actions?.valider_url)">

                            {{-- 1. Besoin d'aide : Traité / En cours / Accompagnements --}}
                            <template x-if="(task.is_aide || task.has_raised_hand) && task.actions?.marquer_traite_url">
                                <button type="button"
                                        class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                                        :disabled="networkOffline || isActionBusy('rp-traite-' + task.key)"
                                        @click="postAction(task.actions.marquer_traite_url, {}, 'rp-traite-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-traite-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                    <span x-text="isActionBusy('rp-traite-' + task.key) ? '{{ __('En cours...') }}' : '{{ __('Traité') }}'"></span>
                                </button>
                            </template>

                            <template x-if="(task.is_aide || task.has_raised_hand) && task.actions?.en_cours_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Mettre la tâche en cours') }}"
                                        :disabled="networkOffline || isActionBusy('rp-encours-' + task.key)"
                                        @click="postAction(task.actions.en_cours_url, {}, 'rp-encours-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-encours-' + task.key) ? 'fa-spinner fa-spin' : 'fa-play'"></i>
                                    <span>{{ __('En cours') }}</span>
                                </button>
                            </template>

                            <template x-if="(task.is_aide || task.has_raised_hand) && task.actions?.suivis_full_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Consulter les accompagnements de cette tâche') }}"
                                        @click="openSuiviAccompagnementsModal(task.actions.suivis_full_url, task.actions.suivis_scope || {}, (selectedStudent()?.apprenant_nom || 'Apprenant') + ' — Accompagnements')">
                                    <i class="fas fa-history"></i>
                                    <span>{{ __('Accompagnements') }}</span>
                                </button>
                            </template>

                            {{-- 2. Doublon MULTIPLE ou En tutorat IN_PROGRESS : Mettre en pause / Autoriser Parallèle --}}
                            <template x-if="task.actions?.pause_url">
                                <button type="button"
                                        class="aui-btn aui-btn-warning-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Suspendre cette tâche (En pause)') }}"
                                        :disabled="networkOffline || isActionBusy('rp-pause-' + task.key)"
                                        @click="postAction(task.actions.pause_url, {}, 'rp-pause-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-pause-' + task.key) ? 'fa-spinner fa-spin' : 'fa-pause'"></i>
                                    <span>{{ __('Mettre en pause') }}</span>
                                </button>
                            </template>

                            <template x-if="task.actions?.autoriser_parallele_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Autoriser cette tâche en parallèle sans alerte doublon') }}"
                                        :disabled="networkOffline || isActionBusy('rp-par-' + task.key)"
                                        @click="postAction(task.actions.autoriser_parallele_url, {}, 'rp-par-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-par-' + task.key) ? 'fa-spinner fa-spin' : 'fa-random'"></i>
                                    <span>{{ __('Autoriser Parallèle') }}</span>
                                </button>
                            </template>

                            {{-- 3. En tutorat / Live Coding --}}
                            <template x-if="task.is_encadrement && task.actions?.choisir_lc_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Faire présenter cet apprenant en Live Coding') }}"
                                        :disabled="networkOffline || isActionBusy('rp-lc-pres-' + task.key)"
                                        @click="postAction(task.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: task.realisation_tache_id }, 'rp-lc-pres-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-lc-pres-' + task.key) ? 'fa-spinner fa-spin' : 'fa-video'"></i>
                                    <span>{{ __('Présenter') }}</span>
                                </button>
                            </template>

                            <template x-if="task.is_encadrement && task.actions?.valider_lc_url">
                                <button type="button"
                                        class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Valider le Live Coding et ses pairs') }}"
                                        :disabled="networkOffline || isActionBusy('rp-lc-val-' + task.key)"
                                        @click="postAction(task.actions.valider_lc_url, {}, 'rp-lc-val-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-lc-val-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                                    <span>{{ __('Valider Live Coding') }}</span>
                                </button>
                            </template>

                            <template x-if="task.is_encadrement && task.actions?.non_valide_url">
                                <button type="button"
                                        class="aui-btn aui-btn-danger-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Marquer cette tâche comme Non valide') }}"
                                        :disabled="networkOffline || isActionBusy('rp-lc-nv-' + task.key)"
                                        @click="postAction(task.actions.non_valide_url, {}, 'rp-lc-nv-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-lc-nv-' + task.key) ? 'fa-spinner fa-spin' : 'fa-ban'"></i>
                                    <span>{{ __('Non valide') }}</span>
                                </button>
                            </template>

                            {{-- 4. Validation : Un seul bouton split unifié --}}
                            <template x-if="task.is_validation && task.actions?.valider_url">
                                <div class="relative inline-flex" @click.stop>
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-r-none"
                                            :data-aui-tooltip="Number(task.pairs_eligibles_count || 0) > 0 ? 'Validation intermédiaire avec ' + task.pairs_eligibles_count + ' pair(s)' : 'Validation intermédiaire'"
                                            :disabled="networkOffline || isActionBusy('rp-val-' + task.key)"
                                            @click="postAction(task.actions.valider_url, {
                                                target_code: 'VALIDE_INTERMEDIAIRE',
                                                avec_pairs: Number(task.pairs_eligibles_count || 0) > 0,
                                                pairs_target_code: 'VALIDE_INTERMEDIAIRE'
                                            }, 'rp-val-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-val-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                        <span x-text="Number(task.pairs_eligibles_count || 0) > 0 ? ('Val. interm. + Pairs (' + task.pairs_eligibles_count + ')') : 'Val. intermédiaire'"></span>
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-l-none border-l-0 px-1.5"
                                            data-aui-tooltip="{{ __('Autres choix de validation') }}"
                                            :disabled="networkOffline || isActionBusy('rp-val-' + task.key)"
                                            @click.stop="openDropdownId = (openDropdownId === ('rp-' + task.key) ? null : ('rp-' + task.key))">
                                        <i class="fas fa-chevron-down text-[10px]"></i>
                                    </button>
                                    <div x-show="openDropdownId === ('rp-' + task.key)"
                                         x-cloak
                                         class="absolute left-0 top-7 w-60 rounded-lg border p-1 text-left text-xs"
                                         style="z-index: var(--aui-z-dropdown); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                                        <button type="button"
                                                class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                @click="postAction(task.actions.valider_url, { target_code: 'APPROVED', avec_pairs: false }, 'rp-val-' + task.key)">
                                            <i class="fas fa-check-circle"></i>{{ __('Valider (sans pairs)') }}
                                        </button>
                                        <template x-if="Number(task.pairs_eligibles_count || 0) > 0">
                                            <div>
                                                <button type="button"
                                                        class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                        @click="postAction(task.actions.valider_url, { target_code: 'VALIDE_INTERMEDIAIRE', avec_pairs: false }, 'rp-val-' + task.key)">
                                                    <i class="fas fa-check"></i>{{ __('Validation intermédiaire (sans pairs)') }}
                                                </button>
                                                <button type="button"
                                                        class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                        @click="postAction(task.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'APPROVED' }, 'rp-val-' + task.key)">
                                                    <i class="fas fa-check-double"></i>
                                                    <span x-text="'Valider + Pairs en Validé (' + task.pairs_eligibles_count + ')'"></span>
                                                </button>
                                                <button type="button"
                                                        class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                                        @click="postAction(task.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'VALIDE_INTERMEDIAIRE' }, 'rp-val-' + task.key)">
                                                    <i class="fas fa-forward"></i>
                                                    <span x-text="'Valider + Pairs en Val. interm. (' + task.pairs_eligibles_count + ')'"></span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </article>
                </template>
            </div>

            {{-- CONTENU ONGLET 2 : Progression Compétences APC (lazy-load au clic) --}}
            <div class="space-y-2.5 p-3 text-xs" x-show="rightPanelTab === 'competences'" x-cloak>
                <template x-if="loadingCompetences">
                    <div class="space-y-2 animate-pulse py-2" aria-hidden="true">
                        @for ($csk = 0; $csk < 3; $csk++)
                            <div class="rounded-lg border p-2.5 space-y-2" style="border-color: var(--aui-border);">
                                <div class="flex justify-between gap-2">
                                    <div class="h-3.5 w-2/3 rounded" style="background-color: var(--aui-border);"></div>
                                    <div class="h-3.5 w-10 rounded" style="background-color: var(--aui-surface-subtle);"></div>
                                </div>
                                <div class="h-2 w-full rounded-full" style="background-color: var(--aui-surface-subtle);"></div>
                            </div>
                        @endfor
                    </div>
                </template>

                <template x-if="!loadingCompetences && activeStudentCompetences()">
                    <div class="space-y-2.5">
                        {{-- Résumé APC global --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-2.5 py-2"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="aui-badge aui-badge-brand aui-tabular"
                                      x-text="'Moy. ' + (activeStudentCompetences().summary?.avg_progression !== null ? (activeStudentCompetences().summary.avg_progression + '%') : '—')"></span>
                                <span class="aui-badge aui-badge-success aui-tabular"
                                      x-text="(activeStudentCompetences().summary?.validees || 0) + ' validée(s)'"></span>
                                <span class="aui-badge aui-badge-info aui-tabular"
                                      x-text="(activeStudentCompetences().summary?.en_cours || 0) + ' en cours'"></span>
                            </div>
                            <template x-if="activeStudentCompetences().summary?.full_url">
                                <a :href="activeStudentCompetences().summary.full_url"
                                   target="_blank"
                                   rel="noopener"
                                   class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                                   data-aui-tooltip="{{ __('Ouvrir le suivi APC complet') }}">
                                    <i class="fas fa-external-link-alt text-[10px]"></i>
                                    <span>{{ __('Suivi APC') }}</span>
                                </a>
                            </template>
                        </div>

                        <template x-if="(activeStudentCompetences().competences || []).length === 0">
                            <div class="rounded-lg border border-dashed px-3 py-6 text-center text-xs"
                                 style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                                {{ __('Aucune progression APC enregistrée pour cet apprenant.') }}
                            </div>
                        </template>

                        {{-- Liste des compétences avec accordéon micro-compétences --}}
                        <template x-for="comp in (activeStudentCompetences().competences || [])" :key="'comp-' + comp.id">
                            <article class="rounded-lg border p-2.5 transition"
                                     :style="comp.is_active_project ? 'border-color: var(--aui-brand-soft-border); background-color: var(--aui-surface);' : 'border-color: var(--aui-border); background-color: var(--aui-surface);'">
                                <button type="button"
                                        class="w-full text-left"
                                        @click="toggleCompetenceAccordion(comp.id)">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1">
                                                <template x-if="comp.code">
                                                    <span class="aui-badge aui-badge-neutral aui-tabular font-semibold" x-text="comp.code"></span>
                                                </template>
                                                <template x-if="comp.is_active_project">
                                                    <span class="aui-badge aui-badge-brand">{{ __('Projet actif') }}</span>
                                                </template>
                                                <span class="aui-badge aui-badge-neutral"
                                                      :style="{ borderColor: comp.etat_color }"
                                                      x-text="comp.etat_nom"></span>
                                            </div>
                                            <div class="mt-1 font-semibold leading-snug" style="color: var(--aui-text);" x-text="comp.nom"></div>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <span class="aui-tabular font-bold" style="color: var(--aui-brand);" x-text="comp.progression_pct + '%'"></span>
                                            <template x-if="(comp.micro_competences || []).length > 0">
                                                <i class="fas text-[10px]"
                                                   style="color: var(--aui-text-muted);"
                                                   :class="expandedCompetenceId === comp.id ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="aui-progress mt-2">
                                        <div class="aui-progress-bar"
                                             :style="{ width: Math.min(100, Math.max(0, Number(comp.progression_pct || 0))) + '%' }"></div>
                                    </div>

                                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-1 text-[11px]" style="color: var(--aui-text-muted);">
                                        <span x-text="comp.has_rythme_data ? ('Rythme : ' + comp.taux_rythme_pct + '%') : '{{ __('Rythme : —') }}'"></span>
                                        <template x-if="comp.lecture_pedagogique">
                                            <span class="truncate" x-text="comp.lecture_pedagogique"></span>
                                        </template>
                                    </div>
                                </button>

                                {{-- Accordéon Micro-compétences --}}
                                <div x-show="expandedCompetenceId === comp.id && (comp.micro_competences || []).length > 0"
                                     x-cloak
                                     class="mt-2 space-y-1.5 border-t pt-2"
                                     style="border-color: var(--aui-border);">
                                    <template x-for="mc in (comp.micro_competences || [])" :key="'mc-' + mc.id">
                                        <div class="space-y-1 rounded-md px-2 py-1"
                                             style="background-color: var(--aui-surface-subtle);">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <div class="min-w-0 flex-1 truncate font-medium" style="color: var(--aui-text);">
                                                    <template x-if="mc.is_active_project">
                                                        <i class="fas fa-circle mr-1 text-[6px]" style="color: var(--aui-brand);"></i>
                                                    </template>
                                                    <span x-text="(mc.code ? mc.code + ' · ' : '') + mc.titre"></span>
                                                </div>
                                                <span class="aui-tabular shrink-0 font-semibold" style="color: var(--aui-text-secondary);"
                                                      x-text="mc.progression_pct + '%'"></span>
                                            </div>
                                            <div class="aui-progress" style="height: 0.3rem;">
                                                <div class="aui-progress-bar"
                                                     :style="{ width: Math.min(100, Math.max(0, Number(mc.progression_pct || 0))) + '%' }"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </article>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Pied du panneau : ouvrir le CRUD complet des tâches de cet apprenant en modale native V3 --}}
            <div class="flex items-center justify-between gap-2 border-t px-3 py-2 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <span class="text-[11px]" style="color: var(--aui-text-muted);"
                      x-show="rightPanelTab === 'tasks'"
                      x-text="selectedStudentTasks().length + ' tâche' + (selectedStudentTasks().length > 1 ? 's' : '') + ' affichée' + (selectedStudentTasks().length > 1 ? 's' : '')"></span>
                <span class="text-[11px]" style="color: var(--aui-text-muted);"
                      x-show="rightPanelTab === 'competences'"
                      x-text="(activeStudentCompetences()?.summary?.total || 0) + ' compétence(s) suivie(s)'"></span>
                <template x-if="selectedStudent().taches_full_url">
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Ouvrir toutes ses réalisations de tâches') }}"
                            @click="openRealisationTachesModal(selectedStudent().apprenant_nom + ' — Toutes ses tâches', selectedStudent().taches_scope || {}, selectedStudent().taches_full_url)">
                        <i class="fas fa-list"></i>
                        <span>{{ __('Toutes ses tâches') }}</span>
                    </button>
                </template>
            </div>
        </section>
    </template>
</aside>
