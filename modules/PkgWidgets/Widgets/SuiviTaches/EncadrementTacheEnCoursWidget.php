<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget Formateur : Encadrement des tâches en cours vers le Live Coding (2 colonnes, sans doublon W-03).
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
        return 'Suit les tâches en encadrement (avant Live Coding tutoriel ou post-Live Coding non encore à 100 %) avec jauge vers le seuil et apprenants IN_PROGRESS triés par début.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Apprenants IN_PROGRESS (hors ABSENT/PAUSED) sur tâches en encadrement, triés par début croissant';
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
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $rows = [];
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
                $badges = [
                    ['type' => 'badge', 'value' => __('Début : :d', ['d' => $appRow['date_debut_label']]), 'bg' => '#17a2b8', 'color' => '#ffffff'],
                    ['type' => 'badge', 'value' => __('Tâches : :t', ['t' => $appRow['taches_validees_projet']]), 'bg' => '#6c757d', 'color' => '#ffffff'],
                ];
                if ($appRow['progression_competence_pct'] !== null) {
                    $badges[] = ['type' => 'badge', 'value' => __('Compétence : :p%', ['p' => $appRow['progression_competence_pct']]), 'bg' => '#28a745', 'color' => '#ffffff'];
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

        if (empty($rows) && empty($liveCodingSummaries)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche en cours d’encadrement sur ce périmètre.'));
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Apprenant & Indicateurs'), __('Actions')],
            'rows' => $rows,
            'live_coding_summaries' => $liveCodingSummaries,
            'body_top_view' => 'PkgWidgets::widget.types._encadrement_summaries',
            'link' => $this->defaultCrudRoute(),
        ]);
    }
}
