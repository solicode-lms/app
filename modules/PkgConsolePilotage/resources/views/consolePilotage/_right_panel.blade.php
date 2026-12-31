{{-- ZONE 3 : Panneau Droit Split Intégré (non recouvrant : Tâches contextuelles de l'apprenant sélectionné + Assiduité du jour) --}}
<aside id="console-right-panel"
       class="flex flex-col gap-3 lg:col-span-4"
       x-show="isRightPanelVisible()"
       x-cloak>
    <section class="aui-card flex flex-col overflow-hidden">

        {{-- EN-TÊTE DU PANNEAU DROIT (Bascule 1 clic si Apprenant + Assiduité actifs, sinon titre direct) --}}
        <div class="flex items-center justify-between gap-2 border-b px-3 py-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">

            {{-- Cas A : Apprenant sélectionné + Assiduité active ➔ mini-bascule 2 onglets --}}
            <template x-if="selectedStudent() && hasRightPanelData()">
                <div class="flex min-w-0 flex-1 items-center gap-1">
                    <button type="button"
                            class="aui-stat-pill min-w-0"
                            :class="{ 'is-active': activeRightPanelView() === 'student' }"
                            @click="rightPanelMode = 'student'">
                        <i class="fas fa-tasks text-[10px]"></i>
                        <span class="truncate max-w-[110px]" x-text="selectedStudent().apprenant_nom"></span>
                        <span class="aui-tabular font-semibold opacity-80" x-text="'(' + selectedStudentTasks().length + ')'"></span>
                    </button>
                    <button type="button"
                            class="aui-stat-pill shrink-0"
                            :class="{ 'is-active': activeRightPanelView() === 'assiduite' }"
                            @click="rightPanelMode = 'assiduite'">
                        <i class="fas fa-user-clock text-[10px]" style="color: var(--aui-status-amber);"></i>
                        <span>{{ __('Assiduité') }}</span>
                        <span class="aui-tabular font-semibold opacity-80" x-text="'(' + rightPanelCount() + ')'"></span>
                    </button>
                </div>
            </template>

            {{-- Cas B : Uniquement Apprenant sélectionné --}}
            <template x-if="selectedStudent() && !hasRightPanelData()">
                <div class="flex min-w-0 flex-1 items-center gap-2 text-xs font-semibold">
                    <i class="fas fa-tasks shrink-0" style="color: var(--aui-brand);"></i>
                    <span class="truncate" style="color: var(--aui-text);" x-text="selectedStudent().apprenant_nom"></span>
                    <span class="aui-badge aui-badge-brand aui-tabular shrink-0"
                          x-text="selectedStudentContextLabel() + ' (' + selectedStudentTasks().length + ')'"></span>
                </div>
            </template>

            {{-- Cas C : Uniquement Assiduité du jour --}}
            <template x-if="!selectedStudent()">
                <div class="flex min-w-0 flex-1 items-center gap-1.5 text-xs font-semibold">
                    <i class="fas fa-user-clock shrink-0" style="color: var(--aui-status-amber);"></i>
                    <span class="truncate">{{ __('Assiduité du jour') }}</span>
                    <span class="aui-badge aui-badge-amber aui-tabular shrink-0"
                          x-text="rightPanelCount() + ' abs.'"></span>
                </div>
            </template>

            {{-- Bouton Fermer / Masquer --}}
            <button type="button"
                    class="aui-btn aui-btn-ghost aui-btn-icon-sm shrink-0"
                    @click="activeRightPanelView() === 'student' ? clearSelectedStudent() : toggleRightPanel()"
                    :title="activeRightPanelView() === 'student' ? '{{ __('Fermer la liste des tâches (Échap)') }}' : '{{ __('Masquer le panneau Assiduité du jour') }}'">
                <i class="fas text-[11px]" :class="activeRightPanelView() === 'student' ? 'fa-times' : 'fa-eye-slash'"></i>
            </button>
        </div>

        {{-- CONTENU 1 : TÂCHES CONTEXTUELLES DE L'APPRENANT SÉLECTIONNÉ --}}
        <template x-if="activeRightPanelView() === 'student' && selectedStudent()">
            <div id="console-student-tasks-panel" class="flex flex-col">
                {{-- Identité compacte + sélecteur de contexte si l'apprenant a des tâches dans plusieurs catégories --}}
                <div class="space-y-2 border-b px-3 py-2.5 text-xs"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="flex items-center gap-2.5">
                        <div class="aui-seat-avatar-wrap">
                            <div class="aui-seat-avatar"
                                 :class="avatarRingClass(selectedStudent())"
                                 x-text="selectedStudent().avatar_initials || 'AP'"></div>
                            <span class="aui-avatar-activity-dot"
                                  :style="activityDotStyle(selectedStudent())"
                                  :title="statutLabel(selectedStudent())">
                                <i :class="activityDotIcon(selectedStudent())"></i>
                            </span>
                            <template x-if="selectedStudent().has_raised_hand">
                                <span class="aui-avatar-hand-badge" title="{{ __("Besoin d'aide") }}">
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

                    {{-- Mini-onglets contextuels (affichés si l'apprenant possède des tâches sur plusieurs contextes) --}}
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

                {{-- Liste scrollable des tâches contextuelles --}}
                <div class="max-h-[calc(100vh-17.5rem)] space-y-2 overflow-y-auto p-3 text-xs">
                    <template x-if="selectedStudentTasks().length === 0">
                        <div class="rounded-lg border border-dashed px-3 py-6 text-center text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                            {{ __('Aucune tâche active dans ce contexte pour cet apprenant.') }}
                        </div>
                    </template>

                    <template x-for="task in selectedStudentTasks()" :key="task.key">
                        <article class="space-y-2 rounded-lg border p-2.5 transition"
                                 :class="task.has_raised_hand ? 'aui-seat--raised' : ''"
                                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <div class="font-semibold leading-snug" style="color: var(--aui-text);" x-text="task.tache_titre"></div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1">
                                        <template x-if="task.has_raised_hand">
                                            <span class="aui-badge aui-badge-danger">
                                                <i class="fas fa-hand-paper text-[9px]"></i>
                                                <span x-text="task.etat_nom || 'Besoin d\'aide'"></span>
                                            </span>
                                        </template>
                                        <template x-if="!task.has_raised_hand && task.etat_nom">
                                            <span class="aui-badge"
                                                  :class="task.kind === 'validation'
                                                      ? (task.priorite === 1 ? 'aui-badge-brand' : 'aui-badge-info')
                                                      : (task.is_presenter ? 'aui-badge-brand' : 'aui-badge-neutral')"
                                                  x-text="task.etat_nom"></span>
                                        </template>
                                        <template x-if="task.parcours_code">
                                            <span :class="parcoursBadgeClass(task.parcours_code)" x-text="'Parcours-' + task.parcours_code"></span>
                                        </template>
                                        <template x-if="task.kind === 'validation' && Number(task.pairs_eligibles_count || 0) > 0">
                                            <span class="aui-badge aui-badge-success aui-tabular"
                                                  x-text="'Pairs : ' + task.pairs_eligibles_count"></span>
                                        </template>
                                        <template x-if="task.kind === 'validation' && task.is_over_48h">
                                            <span class="aui-badge aui-badge-danger">&gt; 48h</span>
                                        </template>
                                    </div>
                                </div>

                                <div class="inline-flex shrink-0 items-center gap-1">
                                    <template x-if="task.actions?.can_discuss && task.actions?.realisation_tache_id">
                                        <button type="button"
                                                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                                @click="openTaskDiscussion(selectedStudent(), task)"
                                                title="{{ __('Discussion sur cette tâche') }}">
                                            <i class="fas fa-comments text-[11px]"></i>
                                        </button>
                                    </template>
                                    <template x-if="task.actions?.can_edit && task.actions?.realisation_tache_id">
                                        <button type="button"
                                                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                                @click="openEditRealisationTache(task.actions.realisation_tache_id)"
                                                title="{{ __('Éditer cette tâche') }}">
                                            <i class="fas fa-pen text-[11px]"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            {{-- Actions strictement logiques pour CETTE tâche (chaque bouton a son spinner individuel) --}}
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                {{-- Traité : UNIQUEMENT si cette tâche est en Besoin d'aide --}}
                                <template x-if="task.has_raised_hand && task.actions?.marquer_traite_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            :disabled="isActionBusy('rp-traite-' + task.key)"
                                            @click="postAction(task.actions.marquer_traite_url, {}, 'rp-traite-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-traite-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                        <span x-text="isActionBusy('rp-traite-' + task.key) ? '{{ __('En cours...') }}' : '{{ __('Traité') }}'"></span>
                                    </button>
                                </template>

                                <template x-if="task.has_raised_hand && task.actions?.en_cours_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-xs"
                                            :disabled="isActionBusy('rp-encours-' + task.key)"
                                            @click="postAction(task.actions.en_cours_url, {}, 'rp-encours-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-encours-' + task.key) ? 'fa-spinner fa-spin' : 'fa-play'"></i>
                                        <span>{{ __('En cours') }}</span>
                                    </button>
                                </template>

                                {{-- Parallèle : UNIQUEMENT si cette tâche est en doublon autorisable --}}
                                <template x-if="task.actions?.autoriser_parallele_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-warning-soft aui-btn-xs"
                                            :disabled="isActionBusy('rp-par-' + task.key)"
                                            @click="postAction(task.actions.autoriser_parallele_url, {}, 'rp-par-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-par-' + task.key) ? 'fa-spinner fa-spin' : 'fa-random'"></i>
                                        <span>{{ __('Parallèle') }}</span>
                                    </button>
                                </template>

                                {{-- Actions Encadrement / Live Coding --}}
                                <template x-if="task.kind === 'encadrement' && task.actions?.choisir_lc_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-xs"
                                            :disabled="isActionBusy('rp-lc-pres-' + task.key)"
                                            @click="postAction(task.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: task.realisation_tache_id }, 'rp-lc-pres-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-lc-pres-' + task.key) ? 'fa-spinner fa-spin' : 'fa-video'"></i>
                                        <span>{{ __('Présenter') }}</span>
                                    </button>
                                </template>

                                <template x-if="task.kind === 'encadrement' && task.actions?.pause_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-warning-soft aui-btn-xs"
                                            :disabled="isActionBusy('rp-lc-pause-' + task.key)"
                                            @click="postAction(task.actions.pause_url, {}, 'rp-lc-pause-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-lc-pause-' + task.key) ? 'fa-spinner fa-spin' : 'fa-pause'"></i>
                                        <span>{{ __('Pause') }}</span>
                                    </button>
                                </template>

                                <template x-if="task.kind === 'encadrement' && task.actions?.valider_lc_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            :disabled="isActionBusy('rp-lc-val-' + task.key)"
                                            @click="postAction(task.actions.valider_lc_url, {}, 'rp-lc-val-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-lc-val-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                                        <span>{{ __('Valider Live Coding') }}</span>
                                    </button>
                                </template>

                                <template x-if="task.kind === 'encadrement' && task.actions?.non_valide_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                            :disabled="isActionBusy('rp-lc-nv-' + task.key)"
                                            @click="postAction(task.actions.non_valide_url, {}, 'rp-lc-nv-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-lc-nv-' + task.key) ? 'fa-spinner fa-spin' : 'fa-ban'"></i>
                                        <span>{{ __('Non valide') }}</span>
                                    </button>
                                </template>

                                {{-- Actions Validation --}}
                                <template x-if="task.kind === 'validation' && task.actions?.valider_url">
                                    <div class="inline-flex flex-wrap items-center gap-1">
                                        <button type="button"
                                                class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                :disabled="isActionBusy('rp-val-inter-' + task.key)"
                                                @click="postAction(task.actions.valider_url, {
                                                    target_code: 'VALIDE_INTERMEDIAIRE',
                                                    avec_pairs: Number(task.pairs_eligibles_count || 0) > 0,
                                                    pairs_target_code: 'VALIDE_INTERMEDIAIRE'
                                                }, 'rp-val-inter-' + task.key)">
                                            <i class="fas" :class="isActionBusy('rp-val-inter-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                            <span x-text="Number(task.pairs_eligibles_count || 0) > 0 ? ('Val. interm. + Pairs (' + task.pairs_eligibles_count + ')') : '{{ __('Val. intermédiaire') }}'"></span>
                                        </button>
                                        <button type="button"
                                                class="aui-btn aui-btn-primary aui-btn-xs"
                                                :disabled="isActionBusy('rp-val-ok-' + task.key)"
                                                @click="postAction(task.actions.valider_url, { target_code: 'APPROVED', avec_pairs: false }, 'rp-val-ok-' + task.key)">
                                            <i class="fas" :class="isActionBusy('rp-val-ok-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check-circle'"></i>
                                            <span>{{ __('Valider') }}</span>
                                        </button>
                                    </div>
                                </template>

                                {{-- Validation rapide sur tâche en cours depuis Ma Classe --}}
                                <template x-if="task.kind === 'en_cours' && task.actions?.valider_url">
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            :disabled="isActionBusy('rp-ip-val-' + task.key)"
                                            @click="postAction(task.actions.valider_url, { target_code: 'VALIDE_INTERMEDIAIRE', avec_pairs: false }, 'rp-ip-val-' + task.key)">
                                        <i class="fas" :class="isActionBusy('rp-ip-val-' + task.key) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                        <span>{{ __('Val. intermédiaire') }}</span>
                                    </button>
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
                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                @click="openRealisationTachesModal(selectedStudent().apprenant_nom + ' — Toutes ses tâches', selectedStudent().taches_scope || {}, selectedStudent().taches_full_url)">
                            <i class="fas fa-list"></i>
                            <span>{{ __('Toutes ses tâches') }}</span>
                        </button>
                    </template>
                </div>
            </div>
        </template>

        {{-- CONTENU 2 : ASSIDUITÉ DU JOUR --}}
        <template x-if="activeRightPanelView() === 'assiduite'">
            <div class="max-h-[calc(100vh-12.5rem)] space-y-2.5 overflow-y-auto p-3 text-xs">
                <template x-if="filteredAbsents().length === 0">
                    <p class="py-6 text-center" style="color: var(--aui-text-muted);">{{ __("Aucune séance ouverte ou absent aujourd'hui.") }}</p>
                </template>
                <template x-for="row in filteredAbsents()" :key="'abs-' + row.id">
                    <div class="space-y-1.5 rounded-lg border p-2.5"
                         :class="row.est_cloturee ? '' : 'aui-table-row-amber'"
                         style="border-color: var(--aui-border);">
                        <div class="flex items-center justify-between gap-1 font-semibold">
                            <span x-text="row.groupe_nom + ' · ' + row.code_seance"></span>
                            <span class="aui-badge aui-tabular"
                                  :class="row.est_cloturee ? 'aui-badge-neutral' : 'aui-badge-amber'"
                                  x-text="row.est_cloturee ? 'Clôturée' : ('Validés ' + row.valides_count + '/' + row.total_apprenants)"></span>
                        </div>
                        <template x-if="(row.non_valides_labels || []).length > 0">
                            <div class="text-[11px]" style="color: var(--aui-status-amber-text);">
                                <strong>{{ __('Non validés :') }}</strong>
                                <span x-text="row.non_valides_labels.join(', ')"></span>
                            </div>
                        </template>
                        <template x-if="(row.absents_labels || []).length > 0">
                            <div class="text-[11px]" style="color: var(--aui-status-danger-text);">
                                <strong>{{ __('Absents :') }}</strong>
                                <span x-text="row.absents_labels.join(', ')"></span>
                            </div>
                        </template>
                        <div class="flex flex-wrap items-center justify-end gap-1 pt-1">
                            <template x-if="row.actions?.appel_modal_url">
                                <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs"
                                        @click="openPresenceModal(row)">
                                    <i class="fas fa-clipboard-check"></i>{{ __('Appel') }}
                                </button>
                            </template>
                            <template x-if="row.actions?.valider_confirmes_url">
                                <button type="button"
                                        class="aui-btn aui-btn-success-soft aui-btn-xs"
                                        :disabled="isActionBusy('abs-val-' + row.id)"
                                        @click="postAction(row.actions.valider_confirmes_url, {}, 'abs-val-' + row.id)">
                                    <i class="fas" :class="isActionBusy('abs-val-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                    <span x-text="isActionBusy('abs-val-' + row.id) ? '{{ __('En cours...') }}' : '{{ __('Valider confirmés') }}'"></span>
                                </button>
                            </template>
                            <template x-if="row.actions?.cloturer_url">
                                <button type="button"
                                        class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                        :disabled="isActionBusy('abs-close-' + row.id)"
                                        @click="confirmCloseSeance(row)">
                                    <i class="fas" :class="isActionBusy('abs-close-' + row.id) ? 'fa-spinner fa-spin' : 'fa-lock'"></i>
                                    <span x-text="isActionBusy('abs-close-' + row.id) ? '{{ __('Clôture...') }}' : '{{ __('Clôturer saisie') }}'"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </section>
</aside>
