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
 * Widget W-03 : Contrôle début de séance des tâches actives (0 ou >1 tâche IN_PROGRESS).
 */
class DebutSeanceTachesActivesWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Tâches actives (Début de séance)';
    }

    public function defaultLabel(): string
    {
        return 'Cohérence des tâches en cours (0 ou >1)';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Contrôle en début de séance que chaque apprenant sur projet actif possède exactement 1 tâche IN_PROGRESS (signale 0 ou >1) et affiche la durée sans tâche en cours basée sur la dernière modification de l\'apprenant (alerte > 10 min).';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Apprenants sur projets actifs avec count(workflow = IN_PROGRESS) != 1 ; durée = now - MAX(historique apprenant), alerte couleur si > 10 min';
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
        return $this->safeRoute('realisationTaches.index');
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

        if (!$stats['has_active_projects']) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun projet actif sur ce périmètre.'));
        }

        if ($stats['anomalies_count'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Tous les apprenants ont exactement 1 tâche IN_PROGRESS.'));
        }

        $rows = [];
        $rowClasses = [];

        foreach ($stats['items'] as $index => $item) {
            $isMulti = $item['anomalie_type'] === 'MULTIPLE';
            $isOver10Min = (bool) ($item['is_over_10min'] ?? false);

            $apprenantCell = [
                'type' => 'stack',
                'title' => $item['apprenant_nom'],
            ];
            if ($isAdmin && !empty($item['groupe_nom'])) {
                $apprenantCell['badges'] = [
                    [
                        'type' => 'badge',
                        'value' => $item['groupe_nom'],
                        'bg' => '#6c757d',
                        'color' => '#ffffff',
                    ],
                ];
            }

            if ($isMulti) {
                $rowClasses[$index] = 'table-warning';
                $etatCell = [
                    'type' => 'stack',
                    'badges' => [
                        [
                            'type' => 'badge',
                            'value' => $item['in_progress_count'] . ' tâches en cours',
                            'bg' => '#fd7e14',
                            'color' => '#ffffff',
                        ],
                    ],
                    'subtitle' => implode(', ', array_slice($item['taches_titles'] ?? [], 0, 2)),
                    'subtitle_class' => 'small text-dark',
                ];
            } else {
                $rowClasses[$index] = $isOver10Min ? 'table-danger' : '';
                $dureeLabel = $item['sans_tache_label'] ?? '< 1min';
                $etatCell = [
                    'type' => 'stack',
                    'badges' => [
                        [
                            'type' => 'badge',
                            'value' => '0 tâche en cours',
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
                ];
            }

            if (!$isMulti && $item['fallback_statut'] === 'ABSENT' && !empty($item['fallback_tache_id'])) {
                $actionCell = [
                    'type' => 'action',
                    'label' => __('Reprendre en cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'btn btn-xs btn-outline-primary',
                    'url' => route('realisationTaches.reprendreDepuisAbsent', ['id' => $item['fallback_tache_id']]),
                ];
            } else {
                $targetTacheId = $isMulti
                    ? ($item['first_in_progress_id'] ?? null)
                    : ($item['fallback_tache_id'] ?? null);

                $actionCell = $targetTacheId
                    ? [
                        'type' => 'link',
                        'label' => __('Voir tâche'),
                        'icon' => 'fas fa-external-link-alt',
                        'class' => 'btn btn-xs btn-outline-secondary',
                        'url' => route('realisationTaches.index', ['contextKey' => 'realisationTache.index', 'action' => 'edit', 'id' => $targetTacheId]),
                    ]
                    : [
                        'type' => 'link',
                        'label' => __('Tâches'),
                        'icon' => 'fas fa-tasks',
                        'class' => 'btn btn-xs btn-outline-secondary',
                        'url' => $this->safeRoute('realisationTaches.index') ?? '#',
                    ];
            }

            $rows[] = [
                $apprenantCell,
                $etatCell,
                $actionCell,
            ];
        }

        return WidgetDataResult::disponible([
            'count' => $stats['anomalies_count'],
            'columns' => [__('Apprenant'), __('État / Durée'), __('Action')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
        ]);
    }
}
