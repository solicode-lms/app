<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget unifié Formateur (fusion W-03 + W-05) : Encadrement de la tâche en cours (2 colonnes).
 */
class EncadrementTacheEnCoursWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Encadrement tâche en cours';
    }

    public function defaultLabel(): string
    {
        return 'Encadrement tâche en cours & Live Coding';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Fusionne le contrôle de début de séance (anomalies 0 ou >1 IN_PROGRESS, absents) et l\'encadrement Live Coding (jauge seuil, apprenants IN_PROGRESS triés par début, mise en pause).';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Apprenants IN_PROGRESS (hors ABSENT/PAUSED) triés par début croissant + anomalies W-03';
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
        return 'PkgWidgets::widget.types.table';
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
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::ADMIN_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        $formateurId = $isAdmin ? null : $user->formateur?->id;

        if (!$isAdmin && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour charger l’encadrement.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $lcStats = app(TacheAffectationService::class)->getLiveCodingTutorielActif($formateurId, null, $scopeFilters);
            $seanceStats = app(RealisationTacheService::class)->getDebutSeanceTachesActives($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $seanceByApprenant = [];
        foreach (($seanceStats['items'] ?? []) as $sItem) {
            if (!empty($sItem['apprenant_id'])) {
                $seanceByApprenant[$sItem['apprenant_id']] = $sItem;
            }
        }

        $rows = [];
        $rowClasses = [];
        $liveCodingSummaries = [];

        foreach (($lcStats['items'] ?? []) as $lcItem) {
            $liveCodingSummaries[] = [
                'tache_titre' => $lcItem['tache_titre'],
                'projet_titre' => $lcItem['projet_titre'],
                'groupe_nom' => $lcItem['groupe_nom'],
                'progression' => (int) round((float) $lcItem['progression']),
                'seuil' => (int) $lcItem['seuil'],
                'seuil_atteint' => (bool) $lcItem['seuil_atteint'],
                'realisees_count' => (int) $lcItem['realisees_count'],
                'actives_count' => (int) $lcItem['actives_count'],
                'is_running' => (bool) $lcItem['is_running'],
                'selected_apprenant_nom' => $lcItem['selected_apprenant_nom'],
                'selected_realisation_tache_id' => $lcItem['selected_realisation_tache_id'],
            ];

            foreach (($lcItem['apprenants_en_cours'] ?? []) as $appRow) {
                $aid = $appRow['apprenant_id'];
                $sInfo = $aid ? ($seanceByApprenant[$aid] ?? null) : null;
                $anomalie = $sInfo['anomalie'] ?? null;

                $badges = [
                    ['type' => 'badge', 'value' => __('Début : :d', ['d' => $appRow['date_debut_label']]), 'bg' => '#17a2b8', 'color' => '#ffffff'],
                    ['type' => 'badge', 'value' => __('Tâches : :t', ['t' => $appRow['taches_validees_projet']]), 'bg' => '#6c757d', 'color' => '#ffffff'],
                ];
                if ($appRow['progression_competence_pct'] !== null) {
                    $badges[] = ['type' => 'badge', 'value' => __('Compétence : :p%', ['p' => $appRow['progression_competence_pct']]), 'bg' => '#28a745', 'color' => '#ffffff'];
                }
                if ($anomalie === 'multi') {
                    $badges[] = ['type' => 'badge', 'value' => __('> 1 tâche IN_PROGRESS'), 'bg' => '#dc3545', 'color' => '#ffffff'];
                }

                $actions = [
                    [
                        'type' => 'link',
                        'label' => __('Voir tâches en cours'),
                        'icon' => 'fas fa-eye',
                        'class' => 'btn btn-xs btn-outline-secondary',
                        'url' => $this->safeRoute('realisationTaches.index', ['contextKey' => 'realisationTache.index', 'action' => 'edit', 'id' => $appRow['realisation_tache_id']]) ?? '#',
                    ],
                    [
                        'type' => 'action',
                        'label' => __('Mettre en pause'),
                        'icon' => 'fas fa-pause',
                        'class' => 'btn btn-xs btn-outline-warning',
                        'url' => route('realisationTaches.mettreEnPauseDepuisWidget', ['id' => $appRow['realisation_tache_id']]),
                    ],
                ];

                if (!empty($lcItem['is_running']) && !empty($lcItem['selected_realisation_tache_id']) && (int) $lcItem['selected_realisation_tache_id'] === (int) $appRow['realisation_tache_id']) {
                    $actions[] = [
                        'type' => 'action',
                        'label' => __('Valider Live Coding'),
                        'icon' => 'fas fa-check-double',
                        'class' => 'btn btn-xs btn-success',
                        'url' => route('realisationTaches.validerLiveCodingTutoriel', ['id' => $lcItem['selected_realisation_tache_id']]),
                    ];
                }

                $idx = count($rows);
                $rowClasses[$idx] = ($anomalie === 'multi') ? 'table-danger' : '';
                $rows[] = [
                    [
                        'type' => 'stack',
                        'title' => $appRow['apprenant_nom'],
                        'badges' => $badges,
                        'subtitle' => $lcItem['tache_titre'] . ' (' . $lcItem['projet_titre'] . ')',
                    ],
                    [
                        'type' => 'actions',
                        'items' => $actions,
                    ],
                ];
            }
        }

        // Ajouter les anomalies W-03 (0 tâche IN_PROGRESS ou absents) non déjà listées
        foreach (($seanceStats['items'] ?? []) as $sItem) {
            if (!in_array($sItem['anomalie'] ?? null, ['zero', 'absent'], true)) {
                continue;
            }
            $badgeAnomalie = ($sItem['anomalie'] === 'absent')
                ? ['type' => 'badge', 'value' => __('Absent'), 'bg' => '#6c757d', 'color' => '#ffffff']
                : ['type' => 'badge', 'value' => __('0 tâche IN_PROGRESS'), 'bg' => '#ffc107', 'color' => '#212529'];

            $idx = count($rows);
            $rowClasses[$idx] = ($sItem['anomalie'] === 'zero' && !empty($sItem['is_over_10min'])) ? 'table-warning' : '';
            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $sItem['apprenant_nom'],
                    'badges' => [$badgeAnomalie],
                    'subtitle' => $sItem['projet_titre'] ?? '-',
                ],
                [
                    'type' => 'actions',
                    'items' => [
                        [
                            'type' => 'link',
                            'label' => __('Voir tâches en cours'),
                            'icon' => 'fas fa-eye',
                            'class' => 'btn btn-xs btn-outline-secondary',
                            'url' => $this->defaultCrudRoute() ?? '#',
                        ],
                    ],
                ],
            ];
        }

        if (empty($rows) && empty($liveCodingSummaries)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche en cours d’encadrement sur ce périmètre.'));
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Apprenant & Indicateurs'), __('Actions')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
            'live_coding_summaries' => $liveCodingSummaries,
            'body_top_view' => 'PkgWidgets::widget.types._encadrement_summaries',
            'link' => $this->defaultCrudRoute(),
        ]);
    }
}
