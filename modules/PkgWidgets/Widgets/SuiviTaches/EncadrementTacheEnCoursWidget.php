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
    public function defaultGuideAnchor(): ?string
    {
        return 'validation-pairs-n1';
    }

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
            $lcStats = app(TacheAffectationService::class)->getEncadrementTachesActives($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $rows = [];
        $liveCodingSummaries = [];
        $isMultiProjets = count($lcStats['items'] ?? []) > 1;

        foreach (($lcStats['items'] ?? []) as $lcItem) {
            $liveCodingSummaries[] = [
                'mode' => $lcItem['mode'] ?? 'live_coding_n1',
                'parcours_code' => $lcItem['parcours_code'] ?? 'N1',
                'tache_affectation_id' => $lcItem['tache_affectation_id'] ?? null,
                'tache_id' => $lcItem['tache_id'],
                'tache_titre' => $lcItem['tache_titre'],
                'tuto_url' => $lcItem['tuto_url'] ?: $this->safeRoute('taches.index', ['contextKey' => 'tache.index', 'action' => 'show', 'id' => $lcItem['tache_id']]),
                'projet_titre' => $lcItem['projet_titre'],
                'groupe_nom' => $lcItem['groupe_nom'],
                'progression' => (int) round((float) $lcItem['progression']),
                'progression_seuil_cible' => (int) floor((float) $lcItem['progression']),
                'seuil' => (int) $lcItem['seuil'],
                'seuil_atteint' => (bool) $lcItem['seuil_atteint'],
                'manquants_pour_seuil' => (int) ($lcItem['manquants_pour_seuil'] ?? 0),
                'realisees_count' => (int) $lcItem['realisees_count'],
                'actives_count' => (int) $lcItem['actives_count'],
                'in_live_coding_count' => (int) ($lcItem['in_live_coding_count'] ?? 0),
                'in_progress_count' => (int) ($lcItem['in_progress_count'] ?? 0),
                'paused_count' => (int) ($lcItem['paused_count'] ?? 0),
                'is_running' => (bool) $lcItem['is_running'],
                'selected_apprenant_nom' => $lcItem['selected_apprenant_nom'],
                'selected_realisation_tache_id' => $lcItem['selected_realisation_tache_id'],
            ];

            $realisations = $lcItem['realisations_tache'] ?? ($lcItem['apprenants_en_cours'] ?? []);
            foreach ($realisations as $appRow) {
                $etatCode = $appRow['etat_code'] ?? 'IN_PROGRESS';
                $etatColor = match ($etatCode) {
                    'IN_PROGRESS' => ['#007bff', '#ffffff'],
                    'PAUSED' => ['#ffc107', '#212529'],
                    'ABSENT' => ['#dc3545', '#ffffff'],
                    'APPROVED', 'VALIDE_INTERMEDIAIRE' => ['#28a745', '#ffffff'],
                    'TO_APPROVE', 'EN_EVALUATION' => ['#17a2b8', '#ffffff'],
                    'IN_LIVE_CODING', 'READY_FOR_LIVE_CODING' => ['#6f42c1', '#ffffff'],
                    default => ['#6c757d', '#ffffff'],
                };

                $badges = [
                    ['type' => 'badge', 'value' => $appRow['etat_nom'] ?? $etatCode, 'bg' => $etatColor[0], 'color' => $etatColor[1]],
                ];
                if ($etatCode === 'IN_PROGRESS') {
                    $badges[] = ['type' => 'badge', 'value' => __('Début : :d', ['d' => $appRow['date_debut_label']]), 'bg' => '#17a2b8', 'color' => '#ffffff'];
                }
                $badges[] = ['type' => 'badge', 'value' => __('Tâches : :t', ['t' => $appRow['taches_validees_projet']]), 'bg' => '#6c757d', 'color' => '#ffffff'];
                if ($appRow['progression_competence_pct'] !== null) {
                    $badges[] = ['type' => 'badge', 'value' => __('Compétence : :p%', ['p' => $appRow['progression_competence_pct']]), 'bg' => '#28a745', 'color' => '#ffffff'];
                }

                $encFilterParams = array_filter([
                    'contextKey' => 'realisationTache.index',
                    'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $lcItem['affectation_projet_id'] ?? null,
                    'filter.realisationTache.tache_id' => $lcItem['tache_id'] ?? null,
                    'action' => 'edit',
                    'id' => $appRow['realisation_tache_id'],
                ], fn ($v) => $v !== null);

                $actions = [
                    [
                        'type' => 'link',
                        'label' => __('Consulter'),
                        'icon' => 'fas fa-eye',
                        'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                        'external' => true,
                        'url' => $this->safeRoute('realisationTaches.index', $encFilterParams) ?? '#',
                    ],
                ];

                if ($etatCode === 'IN_PROGRESS') {
                    $actions[] = [
                        'type' => 'action',
                        'label' => __('Mettre en pause'),
                        'icon' => 'fas fa-pause',
                        'class' => 'aui-btn aui-btn-xs aui-btn-warning-soft',
                        'url' => route('realisationTaches.mettreEnPauseDepuisWidget', ['id' => $appRow['realisation_tache_id']]),
                    ];
                }

                $canLaunchLiveCoding = (!empty($lcItem['is_running']) && !empty($lcItem['selected_realisation_tache_id']) && (int) $lcItem['selected_realisation_tache_id'] === (int) $appRow['realisation_tache_id'])
                    || (!empty($lcItem['seuil_atteint']) && in_array($etatCode, ['IN_PROGRESS', 'TO_APPROVE', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING'], true));

                if ($canLaunchLiveCoding) {
                    $actions[] = [
                        'type' => 'action',
                        'label' => !empty($lcItem['is_running']) ? __('Valider Live Coding') : __('Lancer Live Coding'),
                        'icon' => 'fas fa-check-double',
                        'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                        'url' => route('realisationTaches.validerLiveCodingTutoriel', ['id' => $appRow['realisation_tache_id']]),
                    ];
                }

                $stackCell = [
                    'type' => 'stack',
                    'title' => $appRow['apprenant_nom'],
                    'badges' => $badges,
                ];
                if ($isMultiProjets) {
                    $stackCell['meta_items'] = [
                        [
                            'kind' => 'task',
                            'icon' => 'fas fa-tasks',
                            'label' => $lcItem['tache_titre'],
                        ],
                        [
                            'kind' => 'project',
                            'icon' => 'fas fa-folder-open',
                            'label' => $lcItem['projet_titre'],
                            'badge' => $lcItem['groupe_nom'] ?? null,
                        ],
                    ];
                }

                $rows[] = [
                    $stackCell,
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
