<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget W-06 : Besoin d'aide & Blocages (Formateur) + self-service aide/reprise (Apprenant).
 */
class RemediationBlocageWidget extends AbstractWidget
{
    public function defaultGuideAnchor(): ?string
    {
        return 'besoin-aide-libre';
    }

    public function defaultName(): string
    {
        return "Besoin d'aide & Blocages";
    }

    public function defaultLabel(): string
    {
        return "Apprenants à accompagner (Besoin d'aide / Blocages)";
    }

    public function defaultDefinitionMetier(): ?string
    {
        return "Formateur : regroupe exclusivement les demandes Besoin d'aide (suivis ouverts non marqués Traités et état BESOIN_AIDE). Apprenant : affiche uniquement ses tâches Besoin d'aide / Remédiation non traitées (hors tâches ordinaires en cours), avec combo rapide (En cours / En pause / À faire) et lien Modifier filtré.";
    }

    public function defaultFormuleLabel(): ?string
    {
        return "Suivis ouverts (est_traite = false) + état BESOIN_AIDE sans suivi traité (exclusion stricte des tâches déjà traitées et des tâches validées)";
    }

    public function defaultIcon(): string
    {
        return 'fas fa-hands-helping';
    }

    public function defaultColorHex(): string
    {
        return '#dc3545';
    }

    public function defaultColorReference(): ?string
    {
        return 'danger';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function view(WidgetTypeEnum $resolvedType): string
    {
        return 'PkgWidgets::widget.types.besoin_aide_blocages';
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function defaultCrudRoute(): ?string
    {
        return $this->safeRoute('suiviAccompagnements.index');
    }

    public function defaultOrder(): int
    {
        return 6;
    }

    public function defaultRoles(): array
    {
        return [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::APPRENANT_ROLE,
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
            return $this->buildApprenantResult($user, $context);
        }

        $isAdmin = $scope['is_global'];
        $formateurId = $scope['formateur_id'];
        if ($scope['is_formateur'] && !$formateurId) {
            return WidgetDataResult::nonCalculable(__("Profil formateur manquant pour charger les demandes d'accompagnement."));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $statResult = app(\Modules\PkgStatistiques\Services\StatEngine::class)->resolve(
                \Modules\PkgStatistiques\Services\Providers\BlocageStatsProvider::KEY,
                $this->buildStatScope($user, $context)
            );
            $stats = $statResult->payload['raw'] ?? ['total' => 0, 'items' => []];
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $canOpenCrud = $this->canAccessRoute($user, 'suiviAccompagnements.index');
        $crudLink = $canOpenCrud ? $this->safeAuthorizedRoute($user, 'suiviAccompagnements.index') : null;
        $crudEmbeddedLink = $canOpenCrud ? $this->safeAuthorizedRoute($user, 'suiviAccompagnements.index', ['embedded' => 1]) : null;

        if ($stats['total'] === 0 && !$crudLink) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun apprenant à accompagner actuellement.'));
        }

        $canEditRt = $this->canAccessRoute($user, 'realisationTaches.edit');
        $buildConsultUrl = fn (array $item): ?string => $this->safeAuthorizedRoute($user, 'realisationTaches.index', array_filter([
            'contextKey' => 'realisationTache.index',
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
            'filter.realisationTache.tache_id' => $item['tache_id'] ?? null,
            'action' => $canEditRt ? 'edit' : 'show',
            'id' => $item['realisation_tache_id'],
        ], static fn ($v) => $v !== null));

        $etatBadgeColor = static function (?string $etatCode): array {
            return match ($etatCode) {
                WorkflowTacheEnum::BESOIN_AIDE->value => ['#fd7e14', '#ffffff'],
                WorkflowTacheEnum::IN_PROGRESS->value => ['#007bff', '#ffffff'],
                WorkflowTacheEnum::ABSENT->value => ['#dc3545', '#ffffff'],
                WorkflowTacheEnum::PAUSED->value => ['#ffc107', '#212529'],
                WorkflowTacheEnum::REVISION_NECESSAIRE->value => ['#6f42c1', '#ffffff'],
                default => ['#6c757d', '#ffffff'],
            };
        };

        $rows = array_map(function (array $item) use ($user, $buildConsultUrl, $etatBadgeColor): array {
            $sourceBg = match ($item['source']) {
                'Auto post-Validation Live Coding' => '#dc3545',
                'Demande Apprenant' => '#fd7e14',
                default => '#17a2b8',
            };

            $etatCode = $item['etat_code'] ?? null;
            [$etatBg, $etatText] = $etatBadgeColor($etatCode);

            $apprenantCell = [
                'type' => 'stack',
                'title' => $item['apprenant_nom'],
                'badges' => [[
                    'type' => 'badge',
                    'value' => $item['source'],
                    'bg' => $sourceBg,
                    'color' => '#ffffff',
                ]],
            ];

            $tacheBadges = [];
            if (!empty($item['etat_nom'])) {
                $tacheBadges[] = [
                    'type' => 'badge',
                    'value' => $item['etat_nom'],
                    'bg' => $etatBg,
                    'color' => $etatText,
                ];
            }
            $tacheCell = [
                'type' => 'stack',
                'title' => $item['tache_titre'],
                'badges' => $tacheBadges,
            ];
            $metaItems = [];
            if (!empty($item['projet_titre']) && $item['projet_titre'] !== '-') {
                $metaItems[] = [
                    'kind' => 'project',
                    'icon' => 'fas fa-folder-open',
                    'label' => $item['projet_titre'],
                ];
            }
            if (!empty($metaItems)) {
                $tacheCell['meta_items'] = $metaItems;
            }
            if (!empty($item['cause'])) {
                $tacheCell['subtitle'] = __('Cause : :cause', ['cause' => $item['cause']]);
            }

            $consultUrl = $buildConsultUrl($item);
            $authCtx = ['owner_formateur_id' => $item['formateur_id'] ?? null];
            $actionItems = [];

            $marquerUrl = $this->safeAuthorizedRoute($user, 'realisationTaches.marquerAccompagne', ['id' => $item['realisation_tache_id']], $authCtx);
            if ($marquerUrl !== null) {
                $actionItems[] = [
                    'type' => 'action',
                    'label' => __('Traité'),
                    'icon' => 'fas fa-check',
                    'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                    'url' => $marquerUrl,
                ];
            }

            if ($etatCode && !in_array($etatCode, [
                WorkflowTacheEnum::IN_PROGRESS->value,
                WorkflowTacheEnum::APPROVED->value,
                WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value,
            ], true)) {
                $enCoursUrl = $this->safeAuthorizedRoute($user, 'realisationTaches.mettreEnCoursDepuisWidget', ['id' => $item['realisation_tache_id']], $authCtx);
                if ($enCoursUrl !== null) {
                    $actionItems[] = [
                        'type' => 'action',
                        'label' => __('En cours'),
                        'icon' => 'fas fa-play',
                        'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                        'url' => $enCoursUrl,
                    ];
                }
            }

            if ($consultUrl !== null) {
                $actionItems[] = [
                    'type' => 'link',
                    'label' => __('Voir'),
                    'icon' => 'fas fa-external-link-alt',
                    'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                    'external' => true,
                    'url' => $consultUrl,
                ];
            }

            return [
                $apprenantCell,
                $tacheCell,
                [
                    'type' => 'actions',
                    'items' => $actionItems,
                ],
            ];
        }, $stats['items']);

        $buildApprenantFilterOptions = static function (array $list): array {
            $byId = [];
            foreach ($list as $entry) {
                $aid = (string) ($entry['apprenant_id'] ?? '');
                if ($aid === '') {
                    continue;
                }
                if (!isset($byId[$aid])) {
                    $byId[$aid] = [
                        'id' => $aid,
                        'label' => (string) ($entry['apprenant_nom'] ?? 'Apprenant'),
                        'count' => 0,
                    ];
                }
                $byId[$aid]['count']++;
            }

            $options = array_values($byId);
            usort($options, static fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

            return $options;
        };

        $rowApprenantIds = array_map(
            static fn (array $item): string => (string) ($item['apprenant_id'] ?? ''),
            $stats['items']
        );

        $payload = [
            'w06_formateur_mode' => true,
            'count' => $stats['total'],
            'indicators' => [
                [
                    'label' => __('À accompagner'),
                    'value' => $stats['total'],
                    'bg' => $stats['total'] > 0 ? '#dc3545' : '#28a745',
                    'color' => '#ffffff',
                ],
            ],
            'columns' => [__('Apprenant'), __('Tâche'), __('Action')],
            'rows' => $rows,
            'row_apprenant_ids' => $rowApprenantIds,
            'apprenant_filter_options' => $buildApprenantFilterOptions($stats['items']),
        ];

        if ($crudLink) {
            $payload['link'] = $crudLink;
            $payload['link_label'] = __('Suivi des accompagnements');
            $payload['link_modal'] = true;
            $payload['link_modal_url'] = $crudEmbeddedLink;
        }

        return WidgetDataResult::disponible($payload);
    }

    private function buildApprenantResult(User $user, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        $apprenantId = $user->apprenant?->id;
        if (!$apprenantId) {
            return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour afficher vos tâches d\'accompagnement.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $stats = app(RealisationTacheService::class)->getBesoinAideEtRemediationsPourApprenant((int) $apprenantId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($stats['total'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__("Aucune tâche en Besoin d'aide ou en Remédiation."));
        }

        $etatBadgeColor = static function (?string $etatCode): array {
            return match ($etatCode) {
                WorkflowTacheEnum::BESOIN_AIDE->value => ['#fd7e14', '#ffffff'],
                WorkflowTacheEnum::IN_PROGRESS->value => ['#007bff', '#ffffff'],
                WorkflowTacheEnum::PAUSED->value => ['#ffc107', '#212529'],
                WorkflowTacheEnum::TODO->value => ['#6c757d', '#ffffff'],
                WorkflowTacheEnum::REVISION_NECESSAIRE->value => ['#6f42c1', '#ffffff'],
                default => ['#6c757d', '#ffffff'],
            };
        };

        $rows = [];
        $rowFilters = [];
        foreach ($stats['items'] as $index => $item) {
            $tags = [];
            if (!empty($item['is_etat_besoin_aide'])) {
                $tags[] = 'besoin_aide';
            }
            if (!empty($item['has_open_suivi'])) {
                $tags[] = 'suivi_ouvert';
            }
            $rowFilters[$index] = $tags;
            $etatCode = $item['etat_code'] ?? null;
            [$etatBg, $etatText] = $etatBadgeColor($etatCode);
            $sourceBg = match ($item['source']) {
                'Auto post-Validation Live Coding' => '#dc3545',
                'Demande Apprenant' => '#fd7e14',
                default => '#17a2b8',
            };

            $badges = [
                [
                    'type' => 'badge',
                    'value' => $etatCode === WorkflowTacheEnum::BESOIN_AIDE->value ? __("Besoin d'aide") : ($item['etat_nom'] ?: (string) $etatCode),
                    'bg' => $etatBg,
                    'color' => $etatText,
                ],
                [
                    'type' => 'badge',
                    'value' => $item['source'],
                    'bg' => $sourceBg,
                    'color' => '#ffffff',
                ],
            ];

            if (!$item['is_etat_besoin_aide'] && !empty($item['has_open_suivi'])) {
                $badges[] = [
                    'type' => 'badge',
                    'value' => __('Suivi ouvert (attente formateur)'),
                    'bg' => '#dc3545',
                    'color' => '#ffffff',
                ];
            }

            $titlePrefix = $item['tache_ordre'] !== null ? ('#' . $item['tache_ordre'] . ' · ') : '';
            $stackCell = [
                'type' => 'stack',
                'title' => $titlePrefix . $item['tache_titre'],
                'badges' => $badges,
            ];
            if (!empty($item['projet_titre']) && $item['projet_titre'] !== '-') {
                $stackCell['meta_items'] = [[
                    'kind' => 'project',
                    'icon' => 'fas fa-folder-open',
                    'label' => $item['projet_titre'],
                ]];
            }
            if (!empty($item['diagnostic'])) {
                $stackCell['subtitle'] = mb_strimwidth($item['diagnostic'], 0, 90, '…');
            }

            $actionUrl = $this->safeAuthorizedRoute(
                $user,
                'realisationTaches.changerEtatDepuisWidget',
                ['id' => $item['realisation_tache_id']],
                ['owner_apprenant_user_id' => (int) $user->id]
            );
            $actionItems = [];
            if ($actionUrl !== null) {
                $candidates = [
                    WorkflowTacheEnum::IN_PROGRESS->value => [
                        'label' => __('En cours'),
                        'icon' => 'fas fa-play',
                        'class' => 'aui-btn aui-btn-xs aui-btn-primary',
                        'url' => $actionUrl,
                        'method' => 'POST',
                        'payload' => ['etat_code' => WorkflowTacheEnum::IN_PROGRESS->value],
                    ],
                    WorkflowTacheEnum::PAUSED->value => [
                        'label' => __('En pause'),
                        'icon' => 'fas fa-pause',
                        'class' => 'aui-btn aui-btn-xs aui-btn-warning-soft',
                        'url' => $actionUrl,
                        'method' => 'POST',
                        'payload' => ['etat_code' => WorkflowTacheEnum::PAUSED->value],
                    ],
                    WorkflowTacheEnum::TODO->value => [
                        'label' => __('À faire'),
                        'icon' => 'fas fa-list',
                        'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                        'url' => $actionUrl,
                        'method' => 'POST',
                        'payload' => ['etat_code' => WorkflowTacheEnum::TODO->value],
                    ],
                ];
                if ($etatCode && isset($candidates[$etatCode])) {
                    unset($candidates[$etatCode]);
                }
                $candidates = array_values($candidates);
                $primary = array_shift($candidates);
                if ($primary) {
                    $actionItems[] = [
                        'type' => 'action_dropdown',
                        'primary' => $primary,
                        'items' => $candidates,
                    ];
                }
            }

            $canEditOwnTask = !$this->isPreviewMode() && $this->canAccessRoute($user, 'realisationTaches.edit');
            $editUrl = $canEditOwnTask
                ? $this->safeAuthorizedRoute($user, 'realisationTaches.index', array_filter([
                    'contextKey' => 'realisationTache.index',
                    'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
                    'filter.realisationTache.tache_id' => $item['tache_id'] ?? null,
                    'action' => 'edit',
                    'id' => $item['realisation_tache_id'],
                ], static fn ($v) => $v !== null))
                : null;

            if ($editUrl !== null) {
                $actionItems[] = [
                    'type' => 'link',
                    'label' => __('Modifier'),
                    'icon' => 'fas fa-edit',
                    'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                    'external' => true,
                    'url' => $editUrl,
                ];
            }

            $rows[] = [
                $stackCell,
                [
                    'type' => 'actions',
                    'items' => $actionItems,
                ],
            ];
        }

        return WidgetDataResult::disponible([
            'count' => (int) $stats['total'],
            'indicators' => [
                ['label' => __('Total'), 'value' => (int) $stats['total'], 'bg' => '#e9ecef', 'color' => '#212529', 'filter_key' => 'all'],
                ['label' => __("Besoin d'aide"), 'value' => (int) $stats['besoin_aide_count'], 'bg' => $stats['besoin_aide_count'] > 0 ? '#fd7e14' : '#6c757d', 'color' => '#ffffff', 'filter_key' => 'besoin_aide'],
                ['label' => __('Suivi ouvert'), 'value' => (int) $stats['suivi_ouvert_count'], 'bg' => $stats['suivi_ouvert_count'] > 0 ? '#dc3545' : '#6c757d', 'color' => '#ffffff', 'filter_key' => 'suivi_ouvert'],
            ],
            'columns' => [__('Tâche & État'), __('Action')],
            'rows' => $rows,
            'row_filters' => $rowFilters,
        ]);
    }
}
