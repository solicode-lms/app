<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Widget W-04 : File d'évaluation réelle (TO_APPROVE + EN_EVALUATION, sans VALIDE_INTERMEDIAIRE).
 */
class TachesAEvaluerWidget extends AbstractWidget
{
    public function defaultGuideAnchor(): ?string
    {
        return 'regle-non-valide-tutoriel';
    }

    public function defaultName(): string
    {
        return 'Tâches à valider';
    }

    public function defaultLabel(): string
    {
        return 'Tâches en attente de validation';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Liste la file réelle des tâches à évaluer (TO_APPROVE et EN_EVALUATION), en excluant strictement les tâches VALIDE_INTERMEDIAIRE.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Tâches en TO_APPROVE ou EN_EVALUATION triées par état (Live Coding · Tuto avant Tâche normale), nb de pairs décroissant, puis plus ancienne en premier (alerte >= 48h)';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-clipboard-check';
    }

    public function defaultColorHex(): string
    {
        return '#17a2b8';
    }

    public function defaultColorReference(): ?string
    {
        return 'info';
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
        return 4;
    }

    public function defaultRoles(): array
    {
        return [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::EVALUATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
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
        $formateurId = $scope['formateur_id'];

        if ($scope['is_formateur'] && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour charger la file d’évaluation.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $statResult = app(\Modules\PkgStatistiques\Services\StatEngine::class)->resolve(
                \Modules\PkgStatistiques\Services\Providers\ValidationStatsProvider::KEY,
                $this->buildStatScope($user, $context)
            );
            $stats = $statResult->payload['raw'] ?? ['total' => 0, 'items' => []];
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($stats['total'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche en attente d’évaluation.'));
        }

        $hasProjectFilter = !empty($scopeFilters['projet_ids']);
        $rows = [];
        $rowClasses = [];
        $rowFilters = [];

        foreach ($stats['items'] as $index => $item) {
            $rowClasses[$index] = $item['is_over_48h'] ? 'aui-table-row-danger' : '';
            $tags = [$item['priorite'] === 1 ? 'p1' : 'p2'];
            if (!empty($item['is_over_48h'])) {
                $tags[] = 'over_48h';
            }
            $rowFilters[$index] = $tags;

            $prioriteBadge = ($item['priorite'] === 1)
                ? ['type' => 'badge', 'value' => __('Live Coding · Tuto'), 'bg' => '#6f42c1', 'color' => '#ffffff']
                : ['type' => 'badge', 'value' => __('Tâche normale'), 'bg' => '#17a2b8', 'color' => '#ffffff'];

            $statutBadge = $item['statut_code'] === WorkflowTacheEnum::EN_EVALUATION->value
                ? ['type' => 'badge', 'value' => $item['statut_nom'] ?? 'En évaluation', 'bg' => '#6f42c1', 'color' => '#ffffff']
                : ['type' => 'badge', 'value' => $item['statut_nom'] ?? 'À évaluer', 'bg' => '#17a2b8', 'color' => '#ffffff'];

            $waitMinutes = (int) ($item['wait_minutes'] ?? (($item['wait_hours'] ?? 0) * 60));
            $waitLabel = self::formatDureeMinutes($waitMinutes);

            $attenteBadge = $item['is_over_48h']
                ? ['type' => 'badge', 'value' => $waitLabel . ' (> 48h)', 'bg' => '#dc3545', 'color' => '#ffffff']
                : ['type' => 'badge', 'value' => $waitLabel, 'bg' => '#6c757d', 'color' => '#ffffff'];

            $pairsCount = (int) ($item['pairs_eligibles_count'] ?? 0);
            $badges = [$prioriteBadge, $statutBadge, $attenteBadge];
            if ($pairsCount > 0) {
                $badges[] = [
                    'type' => 'badge',
                    'value' => __('Pairs : :c', ['c' => $pairsCount]),
                    'bg' => '#20c997',
                    'color' => '#ffffff',
                ];
            }
            $livrables = $item['livrables'] ?? [];
            if (empty($livrables)) {
                $badges[] = ['type' => 'badge', 'value' => __('Aucun livrable'), 'bg' => '#adb5bd', 'color' => '#212529'];
            } else {
                foreach ($livrables as $liv) {
                    $badges[] = [
                        'type' => 'badge',
                        'value' => '🔗 ' . ($liv['titre'] ?? 'Livrable'),
                        'bg' => '#e9ecef',
                        'color' => '#0056b3',
                        'url' => !empty($liv['lien']) ? $liv['lien'] : null,
                        'external' => !empty($liv['lien']),
                        'title' => $liv['lien'] ?? ($liv['titre'] ?? 'Livrable'),
                    ];
                }
            }

            $tutoUrl = $item['tuto_url'] ?? $this->safeAuthorizedRoute($user, 'taches.index', ['contextKey' => 'tache.index', 'action' => 'show', 'id' => $item['tache_id']]);
            if (!empty($tutoUrl)) {
                $badges[] = [
                    'type' => 'badge',
                    'value' => '📘 Tuto',
                    'bg' => '#17a2b8',
                    'color' => '#ffffff',
                    'url' => $tutoUrl,
                    'external' => true,
                    'title' => __('Consulter le tutoriel de la tâche'),
                ];
            }

            $validerUrl = $this->safeAuthorizedRoute(
                $user,
                'realisationTaches.validerDepuisWidget',
                ['id' => $item['id']],
                ['owner_formateur_id' => $item['formateur_id'] ?? null]
            );

            $baseFilterParams = array_filter([
                'contextKey' => 'realisationTache.index',
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
                'filter.realisationTache.tache_id' => $item['tache_id'] ?? null,
            ], static fn ($v) => $v !== null);
            $groupListParams = $baseFilterParams;
            if (!empty($item['groupe_id'])) {
                $groupListParams['filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id'] = $item['groupe_id'];
            }

            $actions = [];
            if ($validerUrl !== null) {
                if ($pairsCount > 0) {
                    $primaryAction = [
                        'label' => __('Val. intermédiaire + Pairs (:c)', ['c' => $pairsCount]),
                        'icon' => 'fas fa-layer-group',
                        'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                        'url' => $validerUrl,
                        'payload' => ['target_code' => WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value, 'avec_pairs' => true, 'pairs_target_code' => WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value],
                    ];
                    $dropdownItems = [
                        [
                            'label' => __('Valider'),
                            'icon' => 'fas fa-check-circle',
                            'url' => $validerUrl,
                            'payload' => ['target_code' => WorkflowTacheEnum::APPROVED->value, 'avec_pairs' => false],
                        ],
                        [
                            'label' => __('Validation intermédiaire'),
                            'icon' => 'fas fa-check',
                            'url' => $validerUrl,
                            'payload' => ['target_code' => WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value, 'avec_pairs' => false],
                        ],
                        [
                            'label' => __('Valider + Pairs en Validé (:c)', ['c' => $pairsCount]),
                            'icon' => 'fas fa-check-double',
                            'url' => $validerUrl,
                            'payload' => ['target_code' => WorkflowTacheEnum::APPROVED->value, 'avec_pairs' => true, 'pairs_target_code' => WorkflowTacheEnum::APPROVED->value],
                        ],
                        [
                            'label' => __('Valider + Pairs en Validation intermédiaire (:c)', ['c' => $pairsCount]),
                            'icon' => 'fas fa-forward',
                            'url' => $validerUrl,
                            'payload' => ['target_code' => WorkflowTacheEnum::APPROVED->value, 'avec_pairs' => true, 'pairs_target_code' => WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value],
                        ],
                    ];
                } else {
                    $primaryAction = [
                        'label' => __('Validation intermédiaire'),
                        'icon' => 'fas fa-check',
                        'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                        'url' => $validerUrl,
                        'payload' => ['target_code' => WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value, 'avec_pairs' => false],
                    ];
                    $dropdownItems = [
                        [
                            'label' => __('Valider'),
                            'icon' => 'fas fa-check-circle',
                            'url' => $validerUrl,
                            'payload' => ['target_code' => WorkflowTacheEnum::APPROVED->value, 'avec_pairs' => false],
                        ],
                    ];
                }

                $actions[] = [
                    'type' => 'action_dropdown',
                    'primary' => $primaryAction,
                    'items' => $dropdownItems,
                ];
            }

            if ($this->canAccessRoute($user, 'realisationTaches.edit')) {
                $editRtUrl = $this->safeAuthorizedRoute($user, 'realisationTaches.index', array_merge($baseFilterParams, [
                    'action' => 'edit',
                    'id' => $item['id'],
                ]));
                if ($editRtUrl !== null) {
                    $actions[] = [
                        'type' => 'link',
                        'label' => '',
                        'icon' => 'fas fa-edit',
                        'title' => __('Éditer / Donner un avis'),
                        'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                        'external' => true,
                        'url' => $editRtUrl,
                    ];
                }
            }

            $showRtUrl = $this->safeAuthorizedRoute($user, 'realisationTaches.index', array_merge($baseFilterParams, [
                'action' => 'show',
                'id' => $item['id'],
            ]));
            if ($showRtUrl !== null) {
                $actions[] = [
                    'type' => 'link',
                    'label' => '',
                    'icon' => 'fas fa-eye',
                    'title' => __('Afficher la réalisation de tâche'),
                    'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                    'external' => true,
                    'url' => $showRtUrl,
                ];
            }

            $groupRtUrl = $this->safeAuthorizedRoute($user, 'realisationTaches.index', $groupListParams);
            if ($groupRtUrl !== null) {
                $actions[] = [
                    'type' => 'link',
                    'label' => '',
                    'icon' => 'fas fa-list',
                    'title' => __('Liste des tâches de tout le groupe'),
                    'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                    'external' => true,
                    'url' => $groupRtUrl,
                ];
            }

            $tacheOrdre = $item['tache_ordre'] ?? null;
            $metaItems = [
                [
                    'kind' => 'task',
                    'icon' => 'fas fa-tasks',
                    'prefix' => $tacheOrdre !== null ? ('#' . $tacheOrdre) : null,
                    'label' => $item['tache_titre'],
                ],
            ];
            if (!$hasProjectFilter && !empty($item['projet_titre'])) {
                $metaItems[] = [
                    'kind' => 'project',
                    'icon' => 'fas fa-folder-open',
                    'label' => $item['projet_titre'],
                    'badge' => !empty($item['groupe_code']) && $item['groupe_code'] !== '-' ? $item['groupe_code'] : null,
                ];
            }

            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $item['apprenant_nom'],
                    'badges' => $badges,
                    'meta_items' => $metaItems,
                ],
                [
                    'type' => 'actions',
                    'items' => $actions,
                ],
            ];
        }

        $over48hCount = count(array_filter($stats['items'], static fn (array $i): bool => !empty($i['is_over_48h'])));
        $indicators = [
            ['label' => __('Total'), 'value' => (int) $stats['total'], 'bg' => '#e9ecef', 'color' => '#212529', 'filter_key' => 'all'],
            ['label' => __('Live Coding · Tuto'), 'value' => (int) ($stats['p1_count'] ?? 0), 'bg' => '#6f42c1', 'color' => '#ffffff', 'filter_key' => 'p1'],
            ['label' => __('Tâche normale'), 'value' => (int) ($stats['p2_count'] ?? 0), 'bg' => '#17a2b8', 'color' => '#ffffff', 'filter_key' => 'p2'],
        ];
        if ($over48hCount > 0) {
            $indicators[] = ['label' => __('> 48h'), 'value' => $over48hCount, 'bg' => '#dc3545', 'color' => '#ffffff', 'filter_key' => 'over_48h'];
        }

        return WidgetDataResult::disponible([
            'count' => $stats['total'],
            'indicators' => $indicators,
            'columns' => [__('Apprenant & Livrables'), __('Actions')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
            'row_filters' => $rowFilters,
        ]);
    }
}
