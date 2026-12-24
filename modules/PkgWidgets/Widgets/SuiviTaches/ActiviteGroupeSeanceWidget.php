<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget W-03 : Activité du groupe en séance (alertes actives et répartition par parcours N1 / N2 / N3).
 */
class ActiviteGroupeSeanceWidget extends AbstractWidget
{
    public function defaultGuideAnchor(): ?string
    {
        return 'suivi-accompagnement-vs-besoin-aide';
    }

    public function defaultName(): string
    {
        return 'Activité du groupe en séance';
    }

    public function defaultLabel(): string
    {
        return 'Alertes actives et répartition par parcours (N1 / N2 / N3)';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Pilote l’activité du groupe en séance : en-tête Pilotage (% conformes parmi les présents et mesures cliquables), alertes actives (Grands problèmes : doublons, remédiation ou > 1 h sans tâche ; Sans tâche >= 30 min) et répartition des tâches en cours par parcours (Parcours-N1 Imiter/Tuto, Parcours-N2 Prototype & Live Coding Prototype, Parcours-N3 Réalisation), avec groupes dédiés Transition (< 30 min) et Absents.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '% conformes = présents à 1 tâche IN_PROGRESS / présents × 100 (— si 0) ; seuils 30 min / > 1 h ; Parcours-N1 (Imiter/Tuto), Parcours-N2 (Prototype & Live Coding Prototype), Parcours-N3 (Réalisation)';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-tasks';
    }

    public function defaultColorHex(): string
    {
        return '#ffc107';
    }

    public function defaultColorReference(): ?string
    {
        return 'warning';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function view(WidgetTypeEnum $resolvedType): string
    {
        return 'PkgWidgets::widget.types.grouped_activite_groupe_seance';
    }

    public function defaultCrudRoute(): ?string
    {
        return $this->safeRoute('realisationTaches.index', [
            'filter.realisationTache.etatRealisationTache.WorkflowTache.Code' => 'IN_PROGRESS',
        ]);
    }

    public function defaultOrder(): int
    {
        return 3;
    }

    public function defaultRoles(): array
    {
        return [
            Role::ADMIN_ROLE,
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$user->hasAnyRole($this->defaultRoles()) || !$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        $formateurId = $isAdmin ? null : $user->formateur?->id;

        if (!$isAdmin && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour contrôler l’activité du groupe en séance.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $stats = app(RealisationTacheService::class)->getDebutSeanceTachesActives($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if (!$stats['has_active_projects'] || empty($stats['items'])) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun apprenant sur projet actif sur ce périmètre.'));
        }

        $hasGroupOrProjectFilter = !empty($scopeFilters['groupe_ids']) || !empty($scopeFilters['projet_ids']);
        $isAdminSummaryMode = $isAdmin && !$hasGroupOrProjectFilter;
        $hasProjectFilter = !empty($scopeFilters['projet_ids']);

        $groups = $stats['groups'] ?? [];
        $enrichedGroups = [
            'grands_problemes' => array_map([$this, 'enrichApprenantItem'], $groups['grands_problemes'] ?? []),
            'sans_tache_30min' => array_map([$this, 'enrichApprenantItem'], $groups['sans_tache_30min'] ?? []),
            'en_cours_par_niveau' => array_map([$this, 'enrichNiveauGroup'], $groups['en_cours_par_niveau'] ?? []),
            'transition_moins_30min' => array_map([$this, 'enrichApprenantItem'], $groups['transition_moins_30min'] ?? []),
            'absents' => array_map([$this, 'enrichApprenantItem'], $groups['absents'] ?? []),
            'par_groupe' => array_map([$this, 'enrichGroupeSummary'], $groups['par_groupe'] ?? []),
        ];

        return WidgetDataResult::disponible([
            'count' => $stats['total_apprenants'],
            'presents_count' => $stats['presents_count'] ?? 0,
            'conformite_pct' => $stats['conformite_pct'] ?? null,
            'parcours_counts' => $stats['parcours_counts'] ?? ['N1' => 0, 'N2' => 0, 'N3' => 0, 'AUTRE' => 0],
            'grands_problemes_count' => $stats['grands_problemes_count'] ?? 0,
            'sans_tache_30min_count' => $stats['sans_tache_30min_count'] ?? 0,
            'transition_count' => $stats['transition_count'] ?? 0,
            'absents_count' => $stats['absents_count'] ?? 0,
            'is_admin' => $isAdmin,
            'is_admin_summary_mode' => $isAdminSummaryMode,
            'has_project_filter' => $hasProjectFilter,
            'groups' => $enrichedGroups,
        ]);
    }

    /**
     * Ajoute les URLs d'action (`Tâches en cours` et `Toutes ses tâches` pour 0 tâche) sur chaque apprenant.
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function enrichApprenantItem(array $item): array
    {
        $apprenantId = $item['apprenant_id'] ?? null;
        $tachesEnCoursParams = array_filter([
            'contextKey' => 'realisationTache.index',
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
            'filter.realisationTache.RealisationProjet.Apprenant_id' => $apprenantId,
            'filter.realisationTache.etatRealisationTache.WorkflowTache.Code' => 'IN_PROGRESS',
        ], static fn ($v) => $v !== null);
        if (empty($tachesEnCoursParams['filter.realisationTache.RealisationProjet.Affectation_projet_id']) && !empty($item['groupe_id'])) {
            $tachesEnCoursParams['filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id'] = $item['groupe_id'];
        }
        $item['url_taches_en_cours'] = $this->safeRoute('realisationTaches.index', $tachesEnCoursParams) ?? '#';

        $item['url_toutes_taches'] = null;
        if ((int) ($item['in_progress_count'] ?? 0) === 0) {
            $allParams = array_filter([
                'contextKey' => 'realisationTache.index',
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
                'filter.realisationTache.RealisationProjet.Apprenant_id' => $apprenantId,
            ], static fn ($v) => $v !== null);
            if (empty($allParams['filter.realisationTache.RealisationProjet.Affectation_projet_id']) && !empty($item['groupe_id'])) {
                $allParams['filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id'] = $item['groupe_id'];
            }
            $item['url_toutes_taches'] = $this->safeRoute('realisationTaches.index', $allParams) ?? '#';
        }

        if (!empty($item['remediation_taches'])) {
            $item['remediation_taches'] = array_map(function (array $rem): array {
                $rem['url_marquer_accompagne'] = !empty($rem['id'])
                    ? ($this->safeRoute('realisationTaches.marquerAccompagne', ['id' => $rem['id']]) ?? '#')
                    : '#';
                return $rem;
            }, $item['remediation_taches']);
        }

        return $item;
    }

    /**
     * Enrichit un niveau de parcours et ses sous-groupes de tâches avec le lien `Liste groupe`.
     *
     * @param array<string, mixed> $niveau
     * @return array<string, mixed>
     */
    private function enrichNiveauGroup(array $niveau): array
    {
        $niveau['taches'] = array_map(function (array $tache): array {
            $params = [
                'contextKey' => 'realisationTache.index',
                'filter.realisationTache.tache_id' => $tache['tache_id'],
            ];
            if (!empty($tache['affectation_projet_id'])) {
                $params['filter.realisationTache.RealisationProjet.Affectation_projet_id'] = $tache['affectation_projet_id'];
            } elseif (!empty($tache['groupe_id'])) {
                $params['filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id'] = $tache['groupe_id'];
            }

            $tache['url_liste_groupe'] = $this->safeRoute('realisationTaches.index', $params) ?? '#';
            $tache['apprenants'] = array_map([$this, 'enrichApprenantItem'], $tache['apprenants'] ?? []);

            return $tache;
        }, $niveau['taches'] ?? []);

        return $niveau;
    }

    /**
     * Ajoute le lien `Ouvrir ce groupe` (filtre dashboard `groupe_id`) sur chaque synthèse groupe (vue Admin).
     *
     * @param array<string, mixed> $groupe
     * @return array<string, mixed>
     */
    private function enrichGroupeSummary(array $groupe): array
    {
        $groupe['url_ouvrir_groupe'] = !empty($groupe['groupe_id'])
            ? ($this->safeRoute('widgetUtilisateurs.index', ['groupe_id' => $groupe['groupe_id']]) ?? '#')
            : '#';

        return $groupe;
    }
}
