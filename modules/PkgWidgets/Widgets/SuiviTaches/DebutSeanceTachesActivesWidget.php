<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Widget W-03 : Tâches actives par apprenant sur projets actifs (En cours, 0 ou >1 tâche IN_PROGRESS + badge Absent).
 */
class DebutSeanceTachesActivesWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Tâches actives';
    }

    public function defaultLabel(): string
    {
        return 'Tâches actives par apprenant';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Affiche une ligne par apprenant sur projet actif avec sa tâche en cours, signale les anomalies (0 ou >1 tâche IN_PROGRESS), mesure la durée sans tâche basée sur la dernière modification de l\'apprenant (alerte > 10 min) et signale les apprenants absents depuis la gestion d\'absence.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '1 ligne / apprenant sur projet actif ; badge Absent si absent du jour (PkgAbsences) ; durée sans tâche = now - MAX(historique apprenant), alerte rouge si > 10 min';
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
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$user->hasAnyRole([Role::ADMIN_ROLE, Role::FORMATEUR_ROLE]) || !$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $isAdmin = $user->hasRole(Role::ADMIN_ROLE);
        $formateurId = $isAdmin ? null : $user->formateur?->id;

        if (!$isAdmin && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour contrôler les tâches actives.'));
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

        $rows = [];
        $rowClasses = [];

        foreach ($stats['items'] as $index => $item) {
            [$etatCell, $rowClass] = $this->buildEtatCellAndRowClass($item);
            $rowClasses[$index] = $rowClass;

            $apprenantBadges = [];
            if ($isAdmin && !empty($item['groupe_nom'])) {
                $apprenantBadges[] = [
                    'type' => 'badge',
                    'value' => $item['groupe_nom'],
                    'bg' => '#6c757d',
                    'color' => '#ffffff',
                ];
            }
            $apprenantBadges[] = [
                'type' => 'link',
                'label' => __('Tâches en cours'),
                'icon' => 'fas fa-tasks',
                'class' => 'btn btn-xs btn-outline-secondary',
                'url' => $this->safeRoute('realisationTaches.index', [
                    'filter.realisationTache.RealisationProjet.Apprenant_id' => $item['apprenant_id'],
                    'filter.realisationTache.etatRealisationTache.WorkflowTache.Code' => 'IN_PROGRESS',
                ]) ?? '#',
            ];

            $apprenantCell = [
                'type' => 'stack',
                'title' => $item['apprenant_nom'],
                'badges' => $apprenantBadges,
            ];

            $rows[] = [
                $apprenantCell,
                $etatCell,
            ];
        }

        return WidgetDataResult::disponible([
            'count' => $stats['total_apprenants'],
            'columns' => [__('Apprenant'), __('État / Tâche en cours')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
        ]);
    }

    private function buildEtatCellAndRowClass(array $item): array
    {
        $type = $item['anomalie_type'] ?? 'ZERO';
        $isAbsent = (bool) ($item['est_absent_aujourdhui'] ?? false);
        $absentBadge = [
            'type' => 'badge',
            'value' => __('Absent'),
            'bg' => '#343a40',
            'color' => '#ffffff',
        ];

        if ($type === 'ZERO' && $isAbsent) {
            $dureeLabel = $item['sans_tache_label'] ?? '< 1min';
            $isDureeOver10Min = ((int) ($item['sans_tache_minutes'] ?? 0)) > 10;

            return [[
                'type' => 'stack',
                'badges' => [
                    $absentBadge,
                    [
                        'type' => 'badge',
                        'value' => __('0 tâche en cours'),
                        'bg' => $isDureeOver10Min ? '#dc3545' : '#6c757d',
                        'color' => '#ffffff',
                    ],
                    [
                        'type' => 'badge',
                        'value' => __('Sans tâche : :duree', ['duree' => $dureeLabel]),
                        'bg' => $isDureeOver10Min ? '#dc3545' : '#17a2b8',
                        'color' => '#ffffff',
                    ],
                ],
            ], 'table-light'];
        }

        if ($type === 'OK') {
            $badges = [['type' => 'badge', 'value' => __('En cours'), 'bg' => '#28a745', 'color' => '#ffffff']];
            if ($isAbsent) {
                $badges[] = $absentBadge;
            }
            $firstTask = $item['in_progress_taches'][0] ?? [
                'titre' => $item['taches_titles'][0] ?? '',
                'projet_titre' => $item['projet_titre'] ?? '',
            ];

            return [[
                'type' => 'stack',
                'badges' => $badges,
                'subtitle' => $firstTask['titre'] ?? '',
                'subtitle_class' => 'small font-weight-bold text-dark',
                'meta' => $firstTask['projet_titre'] ?? '',
            ], ''];
        }

        if ($type === 'MULTIPLE') {
            $badges = [['type' => 'badge', 'value' => $item['in_progress_count'] . ' ' . __('tâches en cours'), 'bg' => '#fd7e14', 'color' => '#ffffff']];
            if ($isAbsent) {
                $badges[] = $absentBadge;
            }

            $inProgressTaches = $item['in_progress_taches'] ?? array_map(
                static fn (string $titre) => ['titre' => $titre, 'projet_titre' => $item['projet_titre'] ?? ''],
                $item['taches_titles'] ?? []
            );
            $sections = [];
            foreach (array_slice($inProgressTaches, 0, 3) as $task) {
                $section = ['text' => $task['titre'] ?? ''];
                if (!empty($task['projet_titre']) && $task['projet_titre'] !== '-') {
                    $section['badge'] = [
                        'type' => 'badge',
                        'value' => $task['projet_titre'],
                        'bg' => '#e9ecef',
                        'color' => '#495057',
                    ];
                }
                $sections[] = $section;
            }

            return [[
                'type' => 'stack',
                'badges' => $badges,
                'sections' => $sections,
            ], 'table-warning'];
        }

        $isOver10Min = (bool) ($item['is_over_10min'] ?? false);
        $dureeLabel = $item['sans_tache_label'] ?? '< 1min';

        return [[
            'type' => 'stack',
            'badges' => [
                [
                    'type' => 'badge',
                    'value' => __('0 tâche en cours'),
                    'bg' => $isOver10Min ? '#dc3545' : '#6c757d',
                    'color' => '#ffffff',
                ],
                [
                    'type' => 'badge',
                    'value' => __('Sans tâche : :duree', ['duree' => $dureeLabel]),
                    'bg' => $isOver10Min ? '#dc3545' : '#17a2b8',
                    'color' => '#ffffff',
                ],
            ],
        ], $isOver10Min ? 'table-danger' : ''];
    }
}
