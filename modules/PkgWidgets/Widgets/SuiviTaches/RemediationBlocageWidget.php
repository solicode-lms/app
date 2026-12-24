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
use Modules\PkgWidgets\Widgets\Recherche\InterventionRemediationRechercheWidget;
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
        return "Regroupe les demandes Besoin d'aide (BESOIN_AIDE et suivis ouverts non encore marqués Traités par le formateur) ainsi que les inactivités en séance ; permet aussi à l'apprenant de demander de l'aide ou de reprendre librement en cours.";
    }

    public function defaultFormuleLabel(): ?string
    {
        return "Suivis ouverts (est_traite = false) + BESOIN_AIDE (auto > seuil_blocage_minutes ou demande apprenant) + Inactifs séance";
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
        return null;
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
                'Inactif (> seuil séance)' => '#6c757d',
                default => '#17a2b8',
            };

            $isInactif = ($item['source'] === 'Inactif (> seuil séance)');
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
            $actionItems = [];

            if (!$isInactif) {
                $actionItems[] = [
                    'type' => 'action',
                    'label' => __('Traité'),
                    'icon' => 'fas fa-check',
                    'class' => 'btn btn-xs btn-success',
                    'url' => route('realisationTaches.marquerAccompagne', ['id' => $item['realisation_tache_id']]),
                ];
            }

            if ($etatCode && !in_array($etatCode, ['IN_PROGRESS', 'APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
                $actionItems[] = [
                    'type' => 'action',
                    'label' => __('En cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'btn btn-xs btn-outline-primary',
                    'url' => route('realisationTaches.mettreEnCoursDepuisWidget', ['id' => $item['realisation_tache_id']]),
                ];
            }

            $actionItems[] = [
                'type' => 'link',
                'label' => $isInactif
                    ? ($item['duree_label'] ? __('Accompagner (:d)', ['d' => $item['duree_label']]) : __('Accompagner'))
                    : __('Voir'),
                'icon' => 'fas fa-external-link-alt',
                'class' => 'btn btn-xs btn-outline-secondary',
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
                            'class' => 'btn btn-xs btn-outline-warning',
                            'url' => route('realisationTaches.reouvrirAccompagne', ['id' => $item['realisation_tache_id']]),
                        ],
                        [
                            'type' => 'link',
                            'label' => __('Voir'),
                            'icon' => 'fas fa-external-link-alt',
                            'class' => 'btn btn-xs btn-outline-secondary',
                            'external' => true,
                            'url' => $buildEditUrl($item),
                        ],
                    ],
                ],
            ];
        }, $treatedItems);

        $journalUrl = null;
        if (
            app(InterventionRemediationRechercheWidget::class)->canAccessDetail($user)
            || ($this->canAccessDetail($user) && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]))
        ) {
            $journalUrl = $this->safeRoute('admin.PkgTableauBord.indicateurs.intervention', array_filter([
                'from' => 'widgets',
                'filiere_id' => $context?->filiereId,
                'groupe_id' => $context?->groupeId,
                'projet_id' => $context?->projetId,
            ], static fn ($v) => $v !== null));
        } elseif ($user->can('index-remediation')) {
            $journalUrl = $this->safeRoute('remediations.index');
        }

        return WidgetDataResult::disponible([
            'count' => $stats['total'],
            'treated_count' => $treatedCount,
            'default_tab' => $stats['total'] > 0 ? 'active' : 'treated',
            'indicators' => [
                ['label' => __('À accompagner'), 'value' => $stats['total'], 'bg' => $stats['total'] > 0 ? '#dc3545' : '#6c757d', 'color' => '#ffffff'],
                ['label' => __('Traités'), 'value' => $treatedCount, 'bg' => '#28a745', 'color' => '#ffffff'],
            ],
            'columns' => [__('Apprenant'), __('Tâche'), __('Action')],
            'rows' => $rows,
            'treated_rows' => $treatedRows,
            'link' => $journalUrl,
            'link_label' => $journalUrl ? __('Journal complet') : null,
        ]);
    }

    private function buildApprenantResult(User $user, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        $apprenantId = $user->apprenant?->id;
        if (!$apprenantId) {
            return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour afficher vos tâches d\'accompagnement.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $tachesQuery = RealisationTache::query()
                ->with(['tache', 'etatRealisationTache.workflowTache', 'realisationProjet.affectationProjet.projet'])
                ->whereHas('realisationProjet', fn ($q) => $q->where('apprenant_id', $apprenantId))
                ->whereHas('etatRealisationTache.workflowTache', function ($q) {
                    $q->whereIn('code', ['TODO', 'IN_PROGRESS', 'PAUSED', 'REVISION_NECESSAIRE', 'ABSENT', 'BESOIN_AIDE']);
                });

            if (!empty($scopeFilters['projet_ids'])) {
                $tachesQuery->whereHas('realisationProjet.affectationProjet', fn ($q) => $q->whereIn('projet_id', $scopeFilters['projet_ids']));
            }

            $taches = $tachesQuery
                ->orderBy('id')
                ->limit(10)
                ->get();
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($taches->isEmpty()) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche active nécessitant reprise ou aide.'));
        }

        $rows = [];
        foreach ($taches as $rt) {
            $code = optional($rt->etatRealisationTache?->workflowTache)->code;
            $action = match ($code) {
                'ABSENT' => [
                    'type' => 'action',
                    'label' => __('Reprendre en cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'btn btn-xs btn-primary',
                    'url' => route('realisationTaches.reprendreDepuisAbsent', ['id' => $rt->id]),
                ],
                'BESOIN_AIDE' => [
                    'type' => 'action',
                    'label' => __('Reprendre en cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'btn btn-xs btn-primary',
                    'url' => route('realisationTaches.reprendreDepuisBesoinAide', ['id' => $rt->id]),
                ],
                default => [
                    'type' => 'action',
                    'label' => __('Demander aide'),
                    'icon' => 'fas fa-life-ring',
                    'class' => 'btn btn-xs btn-outline-danger',
                    'url' => route('realisationTaches.demanderAideRemediation', ['id' => $rt->id]),
                ],
            };

            $etatBadge = $code === 'BESOIN_AIDE'
                ? ['type' => 'badge', 'value' => __("Besoin d'aide"), 'bg' => '#fd7e14', 'color' => '#ffffff']
                : ['type' => 'badge', 'value' => $rt->etatRealisationTache?->nom ?? $code, 'bg' => '#6c757d', 'color' => '#ffffff'];

            $rows[] = [
                $rt->tache?->titre ?? 'Tâche',
                $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                $etatBadge,
                $action,
            ];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Ma tâche'), __('Projet'), __('État'), __('Action rapide')],
            'rows' => $rows,
        ]);
    }
}
