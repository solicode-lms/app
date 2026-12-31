<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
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
        return 'Pilote l’activité du groupe en séance : en-tête Pilotage (% conformes parmi les présents et mesures cliquables), alertes actives (Grands problèmes : doublons ou > 1 h sans tâche ; Sans tâche >= 30 min) et répartition des tâches en cours par parcours (Parcours-N1 Imiter/Tuto, Parcours-N2 Prototype & Live Coding Prototype, Parcours-N3 Réalisation), avec groupes dédiés Transition (< 30 min) et Absents.';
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
            'filter.realisationTache.etatRealisationTache.WorkflowTache.Code' => WorkflowTacheEnum::IN_PROGRESS->value,
        ]);
    }

    public function defaultOrder(): int
    {
        return 3;
    }

    public function defaultRoles(): array
    {
        return [
            Role::RESPONSABLE_FORMATION_ROLE,
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $scope = $this->resolveDataScope($user);
        if ($scope['is_apprenant']) {
            return WidgetDataResult::accesInterdit();
        }
        $isAdmin = $scope['is_global'];
        $formateurId = $scope['formateur_id'];

        if ($scope['is_formateur'] && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour contrôler l’activité du groupe en séance.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $statResult = app(\Modules\PkgStatistiques\Services\StatEngine::class)->resolve(
                \Modules\PkgStatistiques\Services\Providers\EngagementStatsProvider::KEY,
                $this->buildStatScope($user, $context)
            );
            $stats = $statResult->payload['raw'] ?? [];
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
        $enrichApprenant = fn (array $item): array => $this->enrichApprenantItem($user, $item);
        $enrichedGroups = [
            'grands_problemes' => array_map($enrichApprenant, $groups['grands_problemes'] ?? []),
            'sans_tache_30min' => array_map($enrichApprenant, $groups['sans_tache_30min'] ?? []),
            'en_cours_par_niveau' => array_map(fn (array $n): array => $this->enrichNiveauGroup($user, $n), $groups['en_cours_par_niveau'] ?? []),
            'transition_moins_30min' => array_map($enrichApprenant, $groups['transition_moins_30min'] ?? []),
            'absents' => array_map($enrichApprenant, $groups['absents'] ?? []),
            'par_groupe' => array_map(fn (array $g): array => $this->enrichGroupeSummary($user, $g), $groups['par_groupe'] ?? []),
        ];

        return WidgetDataResult::disponible([
            'count' => $stats['total_apprenants'],
            'has_actions_to_do' => (count($enrichedGroups['grands_problemes']) + count($enrichedGroups['sans_tache_30min']) + count($enrichedGroups['absents'])) > 0,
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
    private function enrichApprenantItem(User $user, array $item): array
    {
        $apprenantId = $item['apprenant_id'] ?? null;
        $tachesEnCoursParams = array_filter([
            'contextKey' => 'realisationTache.index',
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
            'filter.realisationTache.RealisationProjet.Apprenant_id' => $apprenantId,
            'filter.realisationTache.etatRealisationTache.WorkflowTache.Code' => WorkflowTacheEnum::IN_PROGRESS->value,
        ], static fn ($v) => $v !== null);
        if (empty($tachesEnCoursParams['filter.realisationTache.RealisationProjet.Affectation_projet_id']) && !empty($item['groupe_id'])) {
            $tachesEnCoursParams['filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id'] = $item['groupe_id'];
        }
        $item['url_taches_en_cours'] = $this->safeAuthorizedRoute($user, 'realisationTaches.index', $tachesEnCoursParams);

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
            $item['url_toutes_taches'] = $this->safeAuthorizedRoute($user, 'realisationTaches.index', $allParams);
        }

        if (!empty($item['in_progress_taches']) && is_array($item['in_progress_taches'])) {
            $item['in_progress_taches'] = array_map(function (array $task) use ($user): array {
                $task['autoriser_parallele_url'] = (($task['etat_code'] ?? '') === WorkflowTacheEnum::IN_PROGRESS->value && empty($task['is_parallel_allowed']) && !empty($task['id']))
                    ? $this->safeAuthorizedRoute(
                        $user,
                        'realisationTaches.autoriserParallele',
                        ['id' => $task['id']],
                        ['owner_formateur_id' => $task['formateur_id'] ?? null]
                    )
                    : null;

                return $task;
            }, $item['in_progress_taches']);
        }

        return $item;
    }

    /**
     * Enrichit un niveau de parcours et ses sous-groupes de tâches avec le lien `Liste groupe`.
     *
     * @param array<string, mixed> $niveau
     * @return array<string, mixed>
     */
    private function enrichNiveauGroup(User $user, array $niveau): array
    {
        $niveau['taches'] = array_map(function (array $tache) use ($user): array {
            $params = [
                'contextKey' => 'realisationTache.index',
                'filter.realisationTache.tache_id' => $tache['tache_id'],
            ];
            if (!empty($tache['affectation_projet_id'])) {
                $params['filter.realisationTache.RealisationProjet.Affectation_projet_id'] = $tache['affectation_projet_id'];
            } elseif (!empty($tache['groupe_id'])) {
                $params['filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id'] = $tache['groupe_id'];
            }

            $tache['url_liste_groupe'] = $this->safeAuthorizedRoute($user, 'realisationTaches.index', $params);
            $tache['apprenants'] = array_map(fn (array $a): array => $this->enrichApprenantItem($user, $a), $tache['apprenants'] ?? []);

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
    private function enrichGroupeSummary(User $user, array $groupe): array
    {
        $groupe['url_ouvrir_groupe'] = !empty($groupe['groupe_id'])
            ? $this->safeAuthorizedRoute($user, 'widgetUtilisateurs.index', ['groupe_id' => $groupe['groupe_id']])
            : null;

        return $groupe;
    }
}
