<article class="min-w-[260px] max-w-[480px] space-y-1.5 whitespace-normal py-0.5"
         :class="(item.equipe_color_slug || item.equipe_color) ? 'aui-syscolor-border pl-2.5' : ''"
         :data-syscolor="(item.equipe_color_slug || item.equipe_color) ? (item.equipe_color_slug || $store.activeUi.sysColorSlug(item.equipe_color)) : null">

    {{-- Alerte inactivité --}}
    <template x-if="item.inactivite_info">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border px-2.5 py-1 text-xs"
             :style="(item.inactivite_info.gravite === 'danger')
                 ? { backgroundColor: 'var(--aui-status-danger-soft)', borderColor: 'var(--aui-status-danger-border)', color: 'var(--aui-status-danger-text)' }
                 : { backgroundColor: 'var(--aui-status-warning-soft)', borderColor: 'var(--aui-status-warning-border)', color: 'var(--aui-status-warning-text)' }">
            <span>
                <i class="fas fa-user-clock mr-1"></i>
                <strong>{{ __('Inactif :') }}</strong>
                <span x-text="item.inactivite_info.duree_formatee || ''"></span>
                <span class="ml-1 opacity-80" x-text="item.inactivite_info.seance_nom ? ('(' + item.inactivite_info.seance_nom + ')') : ''"></span>
            </span>
            <span class="aui-badge text-[11px]"
                  :class="(item.inactivite_info.gravite === 'danger') ? 'aui-badge-danger' : 'aui-badge-warning'"
                  :title="item.inactivite_info.date_exacte || item.inactivite_info.dernier_changement || ''">
                <i class="fas fa-history mr-1"></i>
                <span x-text="item.inactivite_info.dernier_changement || ''"></span>
            </span>
        </div>
    </template>

    {{-- Ligne 1 : #Numéro + Titre cliquable (lien direct du tutoriel) --}}
    <header class="flex min-w-0 items-start gap-2">
        <template x-if="item.tache_number !== null && item.tache_number !== undefined">
            <span class="mt-0.5 inline-flex h-5 shrink-0 items-center justify-center rounded-md border px-1.5 text-[11px] font-semibold aui-tabular"
                  style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);"
                  x-text="'#' + item.tache_number"></span>
        </template>

        <div class="min-w-0 flex-1 text-sm font-semibold leading-snug">
            <template x-if="item.chapitre_url">
                <a :href="item.chapitre_url"
                   target="_blank"
                   rel="noopener"
                   data-aui-tache-tutorial-link
                   class="group inline items-baseline gap-1 transition-colors hover:underline"
                   style="color: var(--aui-text);"
                   title="{{ __('Ouvrir le tutoriel dans un nouvel onglet') }}">
                    <span x-text="item.tache_display_title || item.tache_titre || '—'"></span>
                    <i class="fas fa-external-link-alt ml-1.5 text-[10px] opacity-60 transition-opacity group-hover:opacity-100"
                       style="color: var(--aui-brand);"></i>
                </a>
            </template>
            <template x-if="!item.chapitre_url">
                <a href="#"
                   class="transition-colors hover:underline"
                   style="color: var(--aui-text);"
                   @click.prevent="openShow(item)"
                   title="{{ __('Afficher le détail de la tâche') }}"
                   x-text="item.tache_display_title || item.tache_titre || '—'"></a>
            </template>
        </div>
    </header>

    {{-- Ligne 2 : 1 seule rangée de badges métier utiles --}}
    <section class="flex flex-wrap items-center gap-1.5 text-xs">
        <template x-if="item.type_chapitre_label">
            <span class="aui-badge text-[11px]"
                  :class="item.type_chapitre_badge_class === 'badge-success' ? 'aui-badge-success' : (item.type_chapitre_badge_class === 'badge-warning' ? 'aui-badge-warning' : (item.type_chapitre_badge_class === 'badge-danger' ? 'aui-badge-danger' : 'aui-badge-info'))"
                  title="{{ __('PkgCompetences::chapitre.type_chapitre') }}">
                <i class="fas fa-book-open mr-1 text-[10px]"></i>
                <span x-text="item.type_chapitre_label"></span>
            </span>
        </template>

        <template x-if="item.phase_evaluation_label">
            <span class="aui-badge aui-badge-neutral text-[11px]" title="{{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }}">
                <i class="fas fa-tag mr-1 text-[10px]"></i>
                <span x-text="item.phase_evaluation_label"></span>
            </span>
        </template>

        <template x-if="item.is_live_coding_eligible">
            <span class="aui-badge aui-badge-brand aui-tabular text-[11px]"
                  :title="'Seuil Live Coding : ' + item.seuil_live_coding + '%'">
                <i class="fas fa-laptop-code mr-1 text-[10px]"></i>
                <span>Live Coding · <strong x-text="item.seuil_live_coding + '%'"></strong></span>
            </span>
        </template>

        <template x-if="item.is_live_coding">
            <span class="aui-badge aui-badge-success text-[11px]">
                <i class="fas fa-video mr-1 text-[10px]"></i>{{ __('Démonstrateur') }}
            </span>
        </template>

        <template x-if="item.tache_date_debut || item.tache_date_fin">
            <span class="aui-badge text-[11px]"
                  :class="item.tache_deadline_is_late ? 'aui-badge-danger' : 'aui-badge-neutral'">
                <i class="far fa-calendar-alt mr-1 text-[10px]"></i>
                <span x-show="item.tache_date_debut" x-text="item.tache_date_debut"></span>
                <i class="fas fa-arrow-right mx-1 text-[9px]" x-show="item.tache_date_debut && item.tache_date_fin"></i>
                <span x-show="item.tache_date_fin"
                      :title="item.tache_date_fin"
                      x-text="item.tache_deadline_human || item.tache_date_fin"></span>
            </span>
        </template>
    </section>

    {{-- Ligne 3 : Contexte anti-répétition (masque Apprenant/Projet si déjà filtrés) --}}
    <footer class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs"
            style="color: var(--aui-text-muted);"
            data-aui-context-footer
            x-show="(!(filters['RealisationProjet.Apprenant_id'] || filters['realisation_projet_id'])) || (!(filters['RealisationProjet.Affectation_projet_id'] || filters['realisation_projet_id'])) || item.mobilisation_ua_label || item.equipe_tache_nom">
        <template x-if="!(filters['RealisationProjet.Apprenant_id'] || filters['realisation_projet_id'])">
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex items-center gap-1">
                    <i class="fas fa-user text-[10px] opacity-75"></i>
                    <a href="#"
                       class="aui-link font-medium"
                       title="{{ __('Filtrer par cet apprenant') }}"
                       @click.prevent="if (item.affectation_projet_id && item.apprenant_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['RealisationProjet.Apprenant_id'] = String(item.apprenant_id); applyFilters(); }"
                       x-text="item.apprenant_nom || '—'"></a>
                </span>
                <template x-for="eq in (item.equipes_apprenant || [])" :key="eq.id">
                    <a href="#"
                       class="aui-syscolor-badge text-[10px] transition-opacity hover:opacity-85"
                       :data-syscolor="eq.color_slug || $store.activeUi.sysColorSlug(eq.color)"
                       @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache.equipe_projet_id'] = String(eq.id); applyFilters(); }">
                        <i class="fas fa-users text-[9px]"></i>
                        <span x-text="eq.nom"></span>
                    </a>
                </template>
            </span>
        </template>

        <template x-if="!(filters['RealisationProjet.Affectation_projet_id'] || filters['realisation_projet_id'])">
            <span class="inline-flex items-center gap-1">
                <span class="opacity-40" x-show="!(filters['RealisationProjet.Apprenant_id'] || filters['realisation_projet_id'])">·</span>
                <i class="fas fa-project-diagram text-[10px] opacity-75"></i>
                <a href="#"
                   class="transition-colors hover:underline"
                   style="color: var(--aui-text-secondary);"
                   title="{{ __('Filtrer par ce projet') }}"
                   @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); applyFilters(); }"
                   x-text="item.projet_titre || '—'"></a>
            </span>
        </template>

        <template x-if="item.mobilisation_ua_label">
            <span class="inline-flex items-center gap-1" style="color: var(--aui-brand);">
                <i class="fas fa-cubes text-[10px]"></i>
                <span x-text="item.mobilisation_ua_label"></span>
            </span>
        </template>

        <template x-if="item.equipe_tache_nom">
            <span class="inline-flex items-center gap-1" :title="item.equipe_tache_description || ''">
                <i class="fas fa-user-tag text-[10px]"></i>
                <span x-text="item.equipe_tache_nom"></span>
            </span>
        </template>
    </footer>

    {{-- Remarques fixées (citation discrète) --}}
    <template x-if="item.remarques_formateur_text">
        <div class="border-l-2 pl-2.5 text-xs leading-snug"
             style="border-color: var(--aui-brand); color: var(--aui-text-secondary);"
             title="{{ __('PkgRealisationTache::realisationTache.remarques_formateur') }}">
            <i class="fas fa-user-tie mr-1 text-[10px]" style="color: var(--aui-brand);"></i>
            <span x-text="item.remarques_formateur_text"></span>
        </div>
    </template>

    <template x-if="item.remarques_apprenant_text">
        <div class="border-l-2 pl-2.5 text-xs leading-snug"
             style="border-color: var(--aui-border-strong); color: var(--aui-text-muted);"
             title="{{ __('PkgRealisationTache::realisationTache.remarques_apprenant') }}">
            <i class="fas fa-comment-dots mr-1 text-[10px]"></i>
            <span x-text="item.remarques_apprenant_text"></span>
        </div>
    </template>
</article>
