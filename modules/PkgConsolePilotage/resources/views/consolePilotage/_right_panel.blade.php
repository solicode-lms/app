{{-- ZONE 3 : Panneau Droit Split Intégré (100 % dédié aux tâches contextuelles de l'apprenant sélectionné, sans scroll interne) --}}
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
                    <i class="fas fa-tasks shrink-0" style="color: var(--aui-brand);"></i>
                    <span class="truncate" style="color: var(--aui-text);" x-text="selectedStudent().apprenant_nom"></span>
                    <span class="aui-badge aui-badge-brand aui-tabular shrink-0"
                          x-text="selectedStudentContextLabel() + ' (' + selectedStudentTasks().length + ')'"></span>
                </div>

                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-icon-sm aui-tooltip shrink-0"
                        @click="clearSelectedStudent()"
                        data-aui-tooltip="{{ __('Fermer (Échap)') }}"
                        aria-label="{{ __('Fermer') }}">
                    <i class="fas fa-times text-[11px]"></i>
                </button>
            </div>

            {{-- Carte d'identité compacte + mini-onglets contextuels (si l'apprenant a des tâches dans plusieurs catégories) --}}
            <div class="space-y-2 border-b px-3 py-2.5 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                <div class="flex items-center gap-2.5">
                    <div class="aui-seat-avatar-wrap">
                        <div class="aui-seat-avatar"
                             :class="avatarRingClass(selectedStudent())"
                             x-text="selectedStudent().avatar_initials || 'AP'"></div>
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
                        <div class="truncate font-semibold" style="color: var(--aui-text);" x-text="selectedStudent().apprenant_nom"></div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1">
                            <template x-if="selectedStudent().parcours_code">
                                <span :class="parcoursBadgeClass(selectedStudent().parcours_code)"
                                      x-text="'Parcours-' + selectedStudent().parcours_code"></span>
                            </template>
                            <span class="aui-badge aui-badge-neutral" x-text="statutLabel(selectedStudent())"></span>
                            <template x-if="selectedStudent().groupe_nom">
                                <span class="truncate text-[11px]" style="color: var(--aui-text-muted);" x-text="selectedStudent().groupe_nom"></span>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1" x-show="selectedStudentContextTabs().length > 1">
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

            {{-- Liste des tâches dédupliquées (En problème / En cours / Encadrement / À valider — zéro doublon) --}}
            <div class="space-y-2 p-3 text-xs">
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
                                              x-text="task.is_presenter ? '{{ __('Live Coding') }}' : '{{ __('Encadrement') }}'"></span>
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
                                        <span :class="parcoursBadgeClass(task.parcours_code)" x-text="'Parcours-' + task.parcours_code"></span>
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

                            {{-- 1. Besoin d'aide : Traité (remet automatiquement BESOIN_AIDE -> En cours) --}}
                            <template x-if="(task.is_aide || task.has_raised_hand) && task.actions?.marquer_traite_url">
                                <button type="button"
                                        class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                                        :disabled="isActionBusy('rp-traite-' + task.key)"
                                        @click="postAction(task.actions.marquer_traite_url, {}, 'rp-traite-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-traite-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                    <span x-text="isActionBusy('rp-traite-' + task.key) ? '{{ __('En cours...') }}' : '{{ __('Traité') }}'"></span>
                                </button>
                            </template>

                            {{-- En cours : remettre explicitement la tâche en IN_PROGRESS --}}
                            <template x-if="(task.is_aide || task.has_raised_hand) && task.actions?.en_cours_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Mettre la tâche en cours') }}"
                                        :disabled="isActionBusy('rp-encours-' + task.key)"
                                        @click="postAction(task.actions.en_cours_url, {}, 'rp-encours-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-encours-' + task.key) ? 'fa-spinner fa-spin' : 'fa-play'"></i>
                                    <span>{{ __('En cours') }}</span>
                                </button>
                            </template>

                            {{-- Consulter les accompagnements de cette tâche --}}
                            <template x-if="(task.is_aide || task.has_raised_hand) && task.actions?.suivis_full_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Consulter les accompagnements de cette tâche') }}"
                                        @click="openSuiviAccompagnementsModal(task.actions.suivis_full_url, task.actions.suivis_scope || {}, (selectedStudent()?.apprenant_nom || 'Apprenant') + ' — Accompagnements')">
                                    <i class="fas fa-history"></i>
                                    <span>{{ __('Accompagnements') }}</span>
                                </button>
                            </template>

                            {{-- 2. Doublon MULTIPLE ou Encadrement IN_PROGRESS : Mettre en pause / Autoriser Parallèle --}}
                            <template x-if="task.actions?.pause_url">
                                <button type="button"
                                        class="aui-btn aui-btn-warning-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Suspendre cette tâche (En pause)') }}"
                                        :disabled="isActionBusy('rp-pause-' + task.key)"
                                        @click="postAction(task.actions.pause_url, {}, 'rp-pause-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-pause-' + task.key) ? 'fa-spinner fa-spin' : 'fa-pause'"></i>
                                    <span>{{ __('Mettre en pause') }}</span>
                                </button>
                            </template>

                            <template x-if="task.actions?.autoriser_parallele_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Autoriser cette tâche en parallèle sans alerte doublon') }}"
                                        :disabled="isActionBusy('rp-par-' + task.key)"
                                        @click="postAction(task.actions.autoriser_parallele_url, {}, 'rp-par-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-par-' + task.key) ? 'fa-spinner fa-spin' : 'fa-random'"></i>
                                    <span>{{ __('Autoriser Parallèle') }}</span>
                                </button>
                            </template>

                            {{-- 3. Encadrement / Live Coding (fusionné même si la tâche est aussi En cours ou À valider) --}}
                            <template x-if="task.is_encadrement && task.actions?.choisir_lc_url">
                                <button type="button"
                                        class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Faire présenter cet apprenant en Live Coding') }}"
                                        :disabled="isActionBusy('rp-lc-pres-' + task.key)"
                                        @click="postAction(task.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: task.realisation_tache_id }, 'rp-lc-pres-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-lc-pres-' + task.key) ? 'fa-spinner fa-spin' : 'fa-video'"></i>
                                    <span>{{ __('Présenter') }}</span>
                                </button>
                            </template>

                            <template x-if="task.is_encadrement && task.actions?.valider_lc_url">
                                <button type="button"
                                        class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Valider le Live Coding et ses pairs') }}"
                                        :disabled="isActionBusy('rp-lc-val-' + task.key)"
                                        @click="postAction(task.actions.valider_lc_url, {}, 'rp-lc-val-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-lc-val-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                                    <span>{{ __('Valider Live Coding') }}</span>
                                </button>
                            </template>

                            <template x-if="task.is_encadrement && task.actions?.non_valide_url">
                                <button type="button"
                                        class="aui-btn aui-btn-danger-soft aui-btn-xs aui-tooltip"
                                        data-aui-tooltip="{{ __('Marquer cette tâche comme Non valide') }}"
                                        :disabled="isActionBusy('rp-lc-nv-' + task.key)"
                                        @click="postAction(task.actions.non_valide_url, {}, 'rp-lc-nv-' + task.key)">
                                    <i class="fas" :class="isActionBusy('rp-lc-nv-' + task.key) ? 'fa-spinner fa-spin' : 'fa-ban'"></i>
                                    <span>{{ __('Non valide') }}</span>
                                </button>
                            </template>

                            {{-- 4. Validation : Un seul bouton split unifié (Val. interm. + Pairs par défaut + chevron tous choix) --}}
                            <template x-if="task.is_validation && task.actions?.valider_url">
                                <div class="relative inline-flex" @click.stop>
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-r-none"
                                            :data-aui-tooltip="Number(task.pairs_eligibles_count || 0) > 0 ? 'Validation intermédiaire avec ' + task.pairs_eligibles_count + ' pair(s)' : 'Validation intermédiaire'"
                                            :disabled="isActionBusy('rp-val-' + task.key)"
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
                                            :disabled="isActionBusy('rp-val-' + task.key)"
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

            {{-- Pied du panneau : ouvrir le CRUD complet des tâches de cet apprenant en modale native V3 --}}
            <div class="flex items-center justify-between gap-2 border-t px-3 py-2 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <span class="text-[11px]" style="color: var(--aui-text-muted);"
                      x-text="selectedStudentTasks().length + ' tâche' + (selectedStudentTasks().length > 1 ? 's' : '') + ' affichée' + (selectedStudentTasks().length > 1 ? 's' : '')"></span>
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
