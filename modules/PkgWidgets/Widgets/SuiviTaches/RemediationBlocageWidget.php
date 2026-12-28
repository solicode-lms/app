<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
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
        return "Suivis ouverts (est_traite = false) + BESOIN_AIDE / EN_REMEDIATION sans suivi traité (exclusion stricte des tâches déjà traitées et des tâches validées)";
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
        $isFormateur = $isAdmin || $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        if (!$isFormateur && $user->hasRole(Role::APPRENANT_ROLE)) {
            return $this->buildApprenantResult($user, $context);
        }

        $formateurId = $isAdmin ? null : $user->formateur?->id;
        if (!$isAdmin && !$formateurId) {
            return WidgetDataResult::nonCalculable(__("Profil formateur manquant pour charger les demandes d'accompagnement."));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $stats = app(RealisationTacheService::class)->getRemediationEtBlocages($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $treatedItems = $stats['treated_items'] ?? [];
        $treatedCount = (int) ($stats['treated_count'] ?? count($treatedItems));

        if ($stats['total'] === 0 && $treatedCount === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun apprenant à accompagner ou en blocage actuellement.'));
        }

        $buildEditUrl = static fn (array $item): string => route('realisationTaches.index', array_filter([
            'contextKey' => 'realisationTache.index',
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
            'filter.realisationTache.tache_id' => $item['tache_id'] ?? null,
            'action' => 'edit',
            'id' => $item['realisation_tache_id'],
        ], static fn ($v) => $v !== null));

        $etatBadgeColor = static function (?string $etatCode): array {
            return match ($etatCode) {
                'BESOIN_AIDE', 'EN_REMEDIATION' => ['#fd7e14', '#ffffff'],
                'IN_PROGRESS' => ['#007bff', '#ffffff'],
                'ABSENT' => ['#dc3545', '#ffffff'],
                'PAUSED' => ['#ffc107', '#212529'],
                'REVISION_NECESSAIRE' => ['#6f42c1', '#ffffff'],
                default => ['#6c757d', '#ffffff'],
            };
        };

        $rows = array_map(static function (array $item) use ($buildEditUrl, $etatBadgeColor): array {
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
                'subtitle' => (!empty($item['projet_titre']) && $item['projet_titre'] !== '-') ? $item['projet_titre'] : null,
            ];

            $editUrl = $buildEditUrl($item);
            $actionItems = [
                [
                    'type' => 'action',
                    'label' => __('Traité'),
                    'icon' => 'fas fa-check',
                    'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                    'url' => route('realisationTaches.marquerAccompagne', ['id' => $item['realisation_tache_id']]),
                ],
            ];

            if ($etatCode && !in_array($etatCode, ['IN_PROGRESS', 'APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
                $actionItems[] = [
                    'type' => 'action',
                    'label' => __('En cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                    'url' => route('realisationTaches.mettreEnCoursDepuisWidget', ['id' => $item['realisation_tache_id']]),
                ];
            }

            $actionItems[] = [
                'type' => 'link',
                'label' => __('Voir'),
                'icon' => 'fas fa-external-link-alt',
                'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                'external' => true,
                'url' => $editUrl,
            ];

            return [
                $apprenantCell,
                $tacheCell,
                [
                    'type' => 'actions',
                    'items' => $actionItems,
                ],
            ];
        }, $stats['items']);

        $treatedRows = array_map(static function (array $item) use ($buildEditUrl, $etatBadgeColor): array {
            $etatCode = $item['etat_code'] ?? null;
            [$etatBg, $etatText] = $etatBadgeColor($etatCode);

            $apprenantCell = [
                'type' => 'stack',
                'title' => $item['apprenant_nom'],
                'badges' => [
                    [
                        'type' => 'badge',
                        'value' => __('Traité'),
                        'bg' => '#28a745',
                        'color' => '#ffffff',
                    ],
                    [
                        'type' => 'badge',
                        'value' => $item['source'],
                        'bg' => '#6c757d',
                        'color' => '#ffffff',
                    ],
                ],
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
                'subtitle' => __('Traité le :d', ['d' => $item['traite_le_label'] ?? '—']),
            ];

            return [
                $apprenantCell,
                $tacheCell,
                [
                    'type' => 'actions',
                    'items' => [
                        [
                            'type' => 'action',
                            'label' => __('Rouvrir'),
                            'icon' => 'fas fa-undo',
                            'class' => 'aui-btn aui-btn-xs aui-btn-warning-soft',
                            'url' => route('realisationTaches.reouvrirAccompagne', ['id' => $item['realisation_tache_id']]),
                        ],
                        [
                            'type' => 'link',
                            'label' => __('Voir'),
                            'icon' => 'fas fa-external-link-alt',
                            'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                            'external' => true,
                            'url' => $buildEditUrl($item),
                        ],
                    ],
                ],
            ];
        }, $treatedItems);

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
        $treatedRowApprenantIds = array_map(
            static fn (array $item): string => (string) ($item['apprenant_id'] ?? ''),
            $treatedItems
        );

        $payload = [
            'count' => $stats['total'],
            'treated_count' => $treatedCount,
            'default_tab' => $stats['total'] > 0 ? 'active' : 'treated',
            'indicators' => [
                ['label' => __('À accompagner'), 'value' => $stats['total'], 'bg' => $stats['total'] > 0 ? '#dc3545' : '#6c757d', 'color' => '#ffffff', 'tab_key' => 'active'],
                ['label' => __('Traités'), 'value' => $treatedCount, 'bg' => '#28a745', 'color' => '#ffffff', 'tab_key' => 'treated'],
            ],
            'columns' => [__('Apprenant'), __('Tâche'), __('Action')],
            'rows' => $rows,
            'treated_rows' => $treatedRows,
            'row_apprenant_ids' => $rowApprenantIds,
            'treated_row_apprenant_ids' => $treatedRowApprenantIds,
            'apprenant_filter_options' => [
                'active' => $buildApprenantFilterOptions($stats['items']),
                'treated' => $buildApprenantFilterOptions($treatedItems),
            ],
        ];

        $canOpenCrud = $user->can('index-suiviAccompagnement') || $isAdmin;
        $crudLink = $canOpenCrud ? $this->safeRoute('suiviAccompagnements.index') : null;
        if ($crudLink) {
            $payload['link'] = $crudLink;
            $payload['link_label'] = __('Suivi des accompagnements');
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
                'BESOIN_AIDE', 'EN_REMEDIATION' => ['#fd7e14', '#ffffff'],
                'IN_PROGRESS' => ['#007bff', '#ffffff'],
                'PAUSED' => ['#ffc107', '#212529'],
                'TODO' => ['#6c757d', '#ffffff'],
                'REVISION_NECESSAIRE' => ['#6f42c1', '#ffffff'],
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
                    'value' => $etatCode === 'BESOIN_AIDE' ? __("Besoin d'aide") : ($item['etat_nom'] ?: (string) $etatCode),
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

            $subtitleParts = [];
            if (!empty($item['projet_titre']) && $item['projet_titre'] !== '-') {
                $subtitleParts[] = $item['projet_titre'];
            }
            if (!empty($item['diagnostic'])) {
                $subtitleParts[] = mb_strimwidth($item['diagnostic'], 0, 90, '…');
            }

            $titlePrefix = $item['tache_ordre'] !== null ? ('#' . $item['tache_ordre'] . ' · ') : '';
            $stackCell = [
                'type' => 'stack',
                'title' => $titlePrefix . $item['tache_titre'],
                'badges' => $badges,
            ];
            if (!empty($subtitleParts)) {
                $stackCell['subtitle'] = implode(' — ', $subtitleParts);
            }

            $actionUrl = route('realisationTaches.changerEtatDepuisWidget', ['id' => $item['realisation_tache_id']]);
            $candidates = [
                'IN_PROGRESS' => [
                    'label' => __('En cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'aui-btn aui-btn-xs aui-btn-primary',
                    'url' => $actionUrl,
                    'method' => 'POST',
                    'payload' => ['etat_code' => 'IN_PROGRESS'],
                ],
                'PAUSED' => [
                    'label' => __('En pause'),
                    'icon' => 'fas fa-pause',
                    'class' => 'aui-btn aui-btn-xs aui-btn-warning-soft',
                    'url' => $actionUrl,
                    'method' => 'POST',
                    'payload' => ['etat_code' => 'PAUSED'],
                ],
                'TODO' => [
                    'label' => __('À faire'),
                    'icon' => 'fas fa-list',
                    'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                    'url' => $actionUrl,
                    'method' => 'POST',
                    'payload' => ['etat_code' => 'TODO'],
                ],
            ];
            if ($etatCode && isset($candidates[$etatCode])) {
                unset($candidates[$etatCode]);
            }
            $candidates = array_values($candidates);
            $primary = array_shift($candidates);

            $editUrl = route('realisationTaches.index', array_filter([
                'contextKey' => 'realisationTache.index',
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['affectation_projet_id'] ?? null,
                'filter.realisationTache.tache_id' => $item['tache_id'] ?? null,
                'action' => 'edit',
                'id' => $item['realisation_tache_id'],
            ], static fn ($v) => $v !== null));

            $actionItems = [];
            if ($primary) {
                $actionItems[] = [
                    'type' => 'action_dropdown',
                    'primary' => $primary,
                    'items' => $candidates,
                ];
            }
            $actionItems[] = [
                'type' => 'link',
                'label' => __('Modifier'),
                'icon' => 'fas fa-edit',
                'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                'external' => true,
                'url' => $editUrl,
            ];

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
