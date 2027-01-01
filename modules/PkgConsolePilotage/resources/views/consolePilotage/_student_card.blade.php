{{-- Composant unifié « Cadre Apprenant » partagé sur les 4 onglets apprenants (Ma Classe, Besoin d'aide, En tutorat, Validation) --}}
@php
    $cardContext = $cardContext ?? 'activite';
    $busyPrefix = match ($cardContext) {
        'aide' => 'aide-c',
        'encadrement' => 'enc-c',
        'validation' => 'val-c',
        default => 'mc',
    };
@endphp

<article class="aui-seat aui-seat--unified cursor-pointer text-xs"
         :class="[
             seatCardClass(row, '{{ $cardContext }}'),
             isStudentSelected(row) ? 'aui-seat--selected' : ''
         ]"
         :style="seatBorderLeftStyle(row, '{{ $cardContext }}')"
         @click="selectStudent(row)"
         @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">

    {{-- Zone 1 : En-tête identique (Anneau SVG + Avatar + Nom + Palier explicite + Signaux) --}}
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
                        :stroke="avatarRingStroke(row, '{{ $cardContext }}')"
                        :stroke-dasharray="avatarRingDasharray(row)" />
            </svg>

            <div class="absolute inset-[3.5px] flex items-center justify-center overflow-hidden rounded-full text-[11px] font-bold"
                 :class="avatarInnerToneClass(row)">
                <template x-if="row.avatar_url">
                    <img :src="row.avatar_url"
                         :alt="row.apprenant_nom || 'Apprenant'"
                         class="h-full w-full object-cover"
                         x-on:error="$el.style.display='none'; if ($el.nextElementSibling) $el.nextElementSibling.style.display='inline-flex';">
                </template>
                <span class="inline-flex h-full w-full items-center justify-center"
                      :style="row.avatar_url ? 'display: none;' : ''"
                      x-text="row.avatar_initials || 'AP'"></span>
            </div>

            <span class="aui-avatar-activity-dot" :style="activityDotStyle(row)">
                <i :class="activityDotIcon(row)"></i>
            </span>
            <template x-if="row.has_raised_hand">
                <span class="aui-avatar-hand-badge">
                    <i class="fas fa-hand-paper"></i>
                </span>
            </template>
        </div>

        <div class="min-w-0 flex-1">
            <div class="truncate font-semibold" style="color: var(--aui-text);" x-text="row.apprenant_nom"></div>
            <div class="mt-0.5 flex flex-wrap items-center gap-1">
                <template x-if="row.parcours_code">
                    <span :class="parcoursBadgeClass(row.parcours_code)" x-text="parcoursPalierLabel(row.parcours_code)"></span>
                </template>
                @if($cardContext === 'aide')
                    <template x-if="Number(row.aide_count || 1) > 1">
                        <span class="aui-badge aui-badge-amber aui-tabular"
                              x-text="'+' + (row.aide_count - 1) + ' autre(s)'"></span>
                    </template>
                @else
                    <template x-if="row.has_raised_hand">
                        <span class="aui-badge aui-badge-danger aui-tabular">
                            <i class="fas fa-hand-paper text-[9px]"></i>
                            <span x-text="Number(row.aide_count || 1) > 1 ? (row.aide_count + ' aides') : 'Aide'"></span>
                        </span>
                    </template>
                @endif
                @if($cardContext === 'encadrement')
                    <template x-if="row.is_presenter">
                        <span class="aui-badge aui-badge-brand">{{ __('Présentateur') }}</span>
                    </template>
                @endif
                @if($cardContext === 'validation')
                    <template x-if="row.pairs_eligibles_count > 0">
                        <span class="aui-badge aui-badge-success aui-tabular" x-text="'Pairs : ' + row.pairs_eligibles_count"></span>
                    </template>
                    <template x-if="row.is_over_48h">
                        <span class="aui-badge aui-badge-danger">&gt; 48h</span>
                    </template>
                @elseif($cardContext === 'activite')
                    <template x-if="Number(row.validation_count || 0) > 0">
                        <span class="aui-badge aui-badge-info aui-tabular" x-text="'À valider (' + row.validation_count + ')'"></span>
                    </template>
                @endif
            </div>
        </div>
    </div>

    {{-- Zone 2 : Tâches complètes en typographie épurée (zéro boîte imbriquée, zéro fond gris) --}}
    <template x-if="row.statut_code !== 'ABSENT' || '{{ $cardContext }}' !== 'activite'">
        <div class="space-y-1.5 pt-0.5">
            <template x-if="(row.display_tasks || row.card_tasks || []).length > 0">
                <div class="space-y-1.5">
                    <template x-for="dt in (row.display_tasks || row.card_tasks || [])" :key="'{{ $cardContext }}-dt-' + row.id + '-' + dt.key">
                        <div class="aui-seat-task">
                            @if($cardContext === 'activite')
                                <template x-if="dt.is_aide">
                                    <span class="aui-badge aui-badge-danger mr-1 align-middle text-[10px]">{{ __('Aide') }}</span>
                                </template>
                                <template x-if="!dt.is_aide && dt.is_multiple">
                                    <span class="aui-badge aui-badge-amber mr-1 align-middle text-[10px]">{{ __('Doublon') }}</span>
                                </template>
                                <template x-if="!dt.is_aide && !dt.is_multiple && dt.is_en_cours && ((row.display_tasks || row.card_tasks || []).length > 1 || dt.is_encadrement)">
                                    <span class="aui-badge aui-badge-success mr-1 align-middle text-[10px]">{{ __('En cours') }}</span>
                                </template>
                                <template x-if="dt.is_encadrement">
                                    <span class="aui-badge aui-badge-brand mr-1 align-middle text-[10px]" x-text="dt.is_presenter ? 'Live Coding' : 'En tutorat'"></span>
                                </template>
                                <template x-if="dt.is_validation">
                                    <span class="aui-badge mr-1 align-middle text-[10px]" :class="dt.is_over_48h ? 'aui-badge-danger' : 'aui-badge-info'">{{ __('À valider') }}</span>
                                </template>
                            @endif
                            <template x-if="dt.tache_ordre !== null && dt.tache_ordre !== undefined">
                                <span class="aui-tabular mr-1 font-semibold" style="color: var(--aui-brand);" x-text="'#' + dt.tache_ordre"></span>
                            </template>
                            <span x-text="dt.tache_titre"></span>
                            <template x-if="showProjectOnTasks() && cleanProjectLabel(dt.projet_titre || row.projet_titre)">
                                <div class="mt-0.5 text-[11px] font-normal" style="color: var(--aui-text-muted);">
                                    <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                                    <span x-text="cleanProjectLabel(dt.projet_titre || row.projet_titre)"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="(row.display_tasks || row.card_tasks || []).length === 0">
                <div class="aui-seat-task" style="color: var(--aui-text-muted);">
                    <div x-text="row.tache_titre ? formatTaskLabel(row.tache_ordre, row.tache_titre) : (row.aide_tache_titre || (row.sans_tache_label ? ('Sans tâche · ' + row.sans_tache_label) : '—'))"></div>
                    <template x-if="showProjectOnTasks() && cleanProjectLabel(row.projet_titre)">
                        <div class="mt-0.5 text-[11px] font-normal">
                            <i class="fas fa-folder-open mr-1 text-[10px]"></i>
                            <span x-text="cleanProjectLabel(row.projet_titre)"></span>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </template>

    {{-- Zone 3 : Pied uniforme : État à gauche | Actions logiques du contexte + Éditer + Détail à droite --}}
    <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5" @click.stop>
        @if($cardContext === 'aide')
            <span class="aui-badge aui-badge-danger">
                <i class="fas fa-hand-paper text-[9px]"></i>
                <span x-text="row.source || 'Besoin d\'aide'"></span>
            </span>
        @elseif($cardContext === 'encadrement')
            <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.etat_nom"></span>
        @elseif($cardContext === 'validation')
            <div class="inline-flex flex-wrap items-center gap-1">
                <span class="aui-badge aui-badge-info"
                      x-text="row.statut_nom || '{{ __('À valider') }}'"></span>
                <template x-if="row.has_live_coding">
                    <span class="aui-badge aui-badge-brand">{{ __('Live Coding') }}</span>
                </template>
            </div>
        @else
            <span class="aui-badge"
                  :class="row.is_live_coding_presenter ? 'aui-badge-brand' : toneBadgeClass(row.tone)"
                  x-text="statutLabel(row)"></span>
        @endif

        <div class="inline-flex flex-wrap items-center gap-1">
            @if($cardContext === 'activite')
                <template x-if="row.has_raised_hand && row.actions?.marquer_traite_url">
                    <button type="button"
                            class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                            :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-traite-' + row.id)"
                            @click="postAction(row.actions.marquer_traite_url, {}, '{{ $busyPrefix }}-traite-' + row.id)">
                        <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-traite-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                        <span x-text="isActionBusy('{{ $busyPrefix }}-traite-' + row.id) ? '...' : '{{ __('Traité') }}'"></span>
                    </button>
                </template>
                <template x-if="row.has_raised_hand && !row.actions?.marquer_traite_url">
                    <button type="button"
                            class="aui-btn aui-btn-danger-soft aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Voir les demandes d\'aide à droite') }}"
                            @click="selectStudent(row, 'aide')">
                        <i class="fas fa-hand-paper"></i>
                        <span x-text="Number(row.aide_count || 1) > 1 ? (row.aide_count + ' aides') : '{{ __('Voir aide') }}'"></span>
                    </button>
                </template>
                <template x-if="row.statut_code === 'MULTIPLE'">
                    <button type="button"
                            class="aui-btn aui-btn-warning-soft aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Choisir quelle tâche mettre en pause ou autoriser en parallèle') }}"
                            @click="selectStudent(row, 'en_cours')">
                        <i class="fas fa-layer-group"></i>
                        <span x-text="'Gérer (' + (row.in_progress_count || 2) + ')'"></span>
                    </button>
                </template>
            @elseif($cardContext === 'aide')
                <template x-if="row.actions?.marquer_traite_url">
                    <button type="button"
                            class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Clôturer l\'aide et remettre en cours') }}"
                            :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-traite-' + row.id)"
                            @click="postAction(row.actions.marquer_traite_url, {}, '{{ $busyPrefix }}-traite-' + row.id)">
                        <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-traite-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                        <span x-text="isActionBusy('{{ $busyPrefix }}-traite-' + row.id) ? '...' : '{{ __('Traité') }}'"></span>
                    </button>
                </template>
                <template x-if="row.actions?.en_cours_url">
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Mettre la tâche en cours') }}"
                            :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-encours-' + row.id)"
                            @click="postAction(row.actions.en_cours_url, {}, '{{ $busyPrefix }}-encours-' + row.id)">
                        <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-encours-' + row.id) ? 'fa-spinner fa-spin' : 'fa-play'"></i>
                        <span>{{ __('En cours') }}</span>
                    </button>
                </template>
                <template x-if="row.actions?.suivis_full_url">
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Consulter les accompagnements de cette tâche') }}"
                            @click="openSuiviAccompagnementsModal(row.actions.suivis_full_url, row.actions.suivis_scope || {}, (row.apprenant_nom || 'Apprenant') + ' — Accompagnements')">
                        <i class="fas fa-history"></i>
                        <span>{{ __('Accompagnements') }}</span>
                    </button>
                </template>
            @elseif($cardContext === 'encadrement')
                <template x-if="row.actions?.choisir_lc_url">
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Faire présenter en Live Coding') }}"
                            :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-pres-' + row.id)"
                            @click="postAction(row.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: row.realisation_tache_id }, '{{ $busyPrefix }}-pres-' + row.id)">
                        <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-pres-' + row.id) ? 'fa-spinner fa-spin' : 'fa-video'"></i>
                        <span>{{ __('Présenter') }}</span>
                    </button>
                </template>
                <template x-if="row.actions?.pause_url">
                    <button type="button"
                            class="aui-btn aui-btn-warning-soft aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Mettre cette tâche en pause') }}"
                            :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-pause-' + row.id)"
                            @click="postAction(row.actions.pause_url, {}, '{{ $busyPrefix }}-pause-' + row.id)">
                        <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-pause-' + row.id) ? 'fa-spinner fa-spin' : 'fa-pause'"></i>
                        <span>{{ __('Pause') }}</span>
                    </button>
                </template>
                <template x-if="row.actions?.valider_lc_url">
                    <button type="button"
                            class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Valider le Live Coding et ses pairs') }}"
                            :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-val-' + row.id)"
                            @click="postAction(row.actions.valider_lc_url, {}, '{{ $busyPrefix }}-val-' + row.id)">
                        <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-val-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                        <span>{{ __('Valider Live Coding') }}</span>
                    </button>
                </template>
                <template x-if="row.actions?.non_valide_url">
                    <button type="button"
                            class="aui-btn aui-btn-danger-soft aui-btn-xs aui-tooltip"
                            data-aui-tooltip="{{ __('Marquer cette tâche Non valide') }}"
                            :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-nv-' + row.id)"
                            @click="postAction(row.actions.non_valide_url, {}, '{{ $busyPrefix }}-nv-' + row.id)">
                        <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-nv-' + row.id) ? 'fa-spinner fa-spin' : 'fa-ban'"></i>
                        <span>{{ __('Non valide') }}</span>
                    </button>
                </template>
            @elseif($cardContext === 'validation')
                <template x-if="row.actions?.valider_url">
                    <div class="relative inline-flex">
                        <button type="button"
                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-r-none"
                                :data-aui-tooltip="row.pairs_eligibles_count > 0 ? 'Validation intermédiaire avec ' + row.pairs_eligibles_count + ' pair(s)' : 'Validation intermédiaire'"
                                :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-' + row.id)"
                                @click="postAction(row.actions.valider_url, {
                                    target_code: 'VALIDE_INTERMEDIAIRE',
                                    avec_pairs: row.pairs_eligibles_count > 0,
                                    pairs_target_code: 'VALIDE_INTERMEDIAIRE'
                                }, '{{ $busyPrefix }}-' + row.id)">
                            <i class="fas" :class="isActionBusy('{{ $busyPrefix }}-' + row.id) ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                            <span x-text="row.pairs_eligibles_count > 0 ? ('Val. + Pairs (' + row.pairs_eligibles_count + ')') : 'Val. interm.'"></span>
                        </button>
                        <button type="button"
                                class="aui-btn aui-btn-success-soft aui-btn-xs aui-tooltip rounded-l-none border-l-0 px-1.5"
                                data-aui-tooltip="{{ __('Autres choix de validation') }}"
                                :disabled="networkOffline || isActionBusy('{{ $busyPrefix }}-' + row.id)"
                                @click.stop="openDropdownId = (openDropdownId === ('{{ $busyPrefix }}-' + row.id) ? null : ('{{ $busyPrefix }}-' + row.id))">
                            <i class="fas fa-chevron-down text-[10px]"></i>
                        </button>
                        <div x-show="openDropdownId === ('{{ $busyPrefix }}-' + row.id)"
                             x-cloak
                             class="absolute right-0 top-7 w-60 rounded-lg border p-1 text-left text-xs"
                             style="z-index: var(--aui-z-dropdown); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                            <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                    @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: false }, '{{ $busyPrefix }}-' + row.id)">
                                <i class="fas fa-check-circle"></i>{{ __('Valider (sans pairs)') }}
                            </button>
                            <template x-if="row.pairs_eligibles_count > 0">
                                <div>
                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                            @click="postAction(row.actions.valider_url, { target_code: 'VALIDE_INTERMEDIAIRE', avec_pairs: false }, '{{ $busyPrefix }}-' + row.id)">
                                        <i class="fas fa-check"></i>{{ __('Validation intermédiaire (sans pairs)') }}
                                    </button>
                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                            @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'APPROVED' }, '{{ $busyPrefix }}-' + row.id)">
                                        <i class="fas fa-check-double"></i>
                                        <span x-text="'Valider + Pairs en Validé (' + row.pairs_eligibles_count + ')'"></span>
                                    </button>
                                    <button type="button" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 hover:bg-[var(--aui-surface-subtle)]"
                                            @click="postAction(row.actions.valider_url, { target_code: 'APPROVED', avec_pairs: true, pairs_target_code: 'VALIDE_INTERMEDIAIRE' }, '{{ $busyPrefix }}-' + row.id)">
                                        <i class="fas fa-forward"></i>
                                        <span x-text="'Valider + Pairs en Val. interm. (' + row.pairs_eligibles_count + ')'"></span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            @endif

            <template x-if="row.actions?.can_edit && row.actions?.realisation_tache_id">
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-xs aui-tooltip"
                        data-aui-tooltip="{{ __('Éditer la tâche') }}"
                        @click="openEditRealisationTache(row.actions.realisation_tache_id)">
                    <i class="fas fa-pen"></i>
                </button>
            </template>

            <button type="button"
                    class="aui-btn aui-btn-xs aui-tooltip"
                    :class="isStudentSelected(row) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                    data-aui-tooltip="{{ __('Afficher le détail à droite') }}"
                    @click="selectStudent(row)">
                <i class="fas fa-tasks"></i>
            </button>
        </div>
    </div>
</article>
