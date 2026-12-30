<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\GroupeDashboardConfigService;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget synthétique Formateur : contrôle rapide du Projet Actif et accès au paramétrage des widgets Apprenants.
 */
class ControleTableauBordApprenantWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Contrôle Tableau de bord Apprenants';
    }

    public function defaultLabel(): string
    {
        return 'Projet actif par groupe et accès au paramétrage des widgets apprenants';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return "Permet au formateur de choisir le Projet Actif affiché par défaut chez les apprenants de chaque groupe et d'ouvrir rapidement la page de paramétrage des widgets actifs/obligatoires.";
    }

    public function defaultFormuleLabel(): ?string
    {
        return '1 ligne par groupe (Projet actif, widgets actifs/obligatoires, séance ouverte, masquages apprenants)';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-sliders-h';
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
        return $this->safeRoute('widgetUtilisateurs.groupeDashboard.index');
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
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $service = app(GroupeDashboardConfigService::class);
        if (!$service->canManageDashboardConfig($user)) {
            return WidgetDataResult::accesInterdit();
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $summaries = $service->getSyntheticSummariesForUser($user, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if (empty($summaries)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun groupe rattaché à votre profil.'));
        }

        $withoutProjetActif = 0;
        $totalObligatoires = 0;
        $rows = [];
        $rowClasses = [];
        $rowFilters = [];
        $projetActifUrl = $this->safeRoute('widgetUtilisateurs.groupeDashboard.projetActif') ?? '#';

        foreach ($summaries as $index => $summary) {
            $hasProjetActif = !empty($summary['projet_actif_id']);
            if (!$hasProjetActif) {
                $withoutProjetActif++;
            }
            $totalObligatoires += (int) $summary['obligatoires_count'];

            $badges = [
                [
                    'type' => 'badge',
                    'value' => __('Actifs : :a/:t', ['a' => $summary['active_widgets_count'], 't' => $summary['total_widgets_count']]),
                    'bg' => '#17a2b8',
                    'color' => '#ffffff',
                ],
                [
                    'type' => 'badge',
                    'value' => __('Obligatoires : :n', ['n' => $summary['obligatoires_count']]),
                    'bg' => $summary['obligatoires_count'] > 0 ? '#007bff' : '#6c757d',
                    'color' => '#ffffff',
                ],
            ];

            if (!empty($summary['seance_ouverte_code'])) {
                $badges[] = [
                    'type' => 'badge',
                    'value' => __('Séance : :s', ['s' => $summary['seance_ouverte_code']]),
                    'bg' => '#ffc107',
                    'color' => '#212529',
                ];
            }

            if ($summary['active_projet_seuil_lc'] !== null) {
                $badges[] = [
                    'type' => 'badge',
                    'value' => __('Seuil LC : :p%', ['p' => $summary['active_projet_seuil_lc']]),
                    'bg' => '#6c757d',
                    'color' => '#ffffff',
                ];
            }

            $alerts = [];
            if ($hasProjetActif && (int) $summary['missing_rp_count'] > 0) {
                $alerts[] = __(':n apprenant(s) sans réalisation sur le projet actif', ['n' => $summary['missing_rp_count']]);
            }
            if ((int) $summary['total_hidden_overrides'] > 0) {
                $alerts[] = __(':n masquage(s) par apprenants', ['n' => $summary['total_hidden_overrides']]);
            }

            $stackCell = [
                'type' => 'stack',
                'title' => $summary['groupe_code'] . ($summary['groupe_nom'] !== $summary['groupe_code'] ? ' — ' . $summary['groupe_nom'] : ''),
                'badges' => $badges,
            ];
            if (!empty($alerts)) {
                $stackCell['subtitle'] = implode(' · ', $alerts);
                $stackCell['subtitle_class'] = ($hasProjetActif && (int) $summary['missing_rp_count'] > 0)
                    ? 'text-xs font-semibold text-amber-600'
                    : 'text-xs text-aui-muted';
            }

            $projetOptions = array_map(
                static fn (array $p): array => [
                    'id' => (string) $p['projet_id'],
                    'label' => $p['titre'],
                ],
                $summary['projets'] ?? []
            );

            $actionItems = [
                [
                    'type' => 'select_action',
                    'field' => 'projet_id',
                    'value' => $summary['projet_actif_id'] ? (string) $summary['projet_actif_id'] : '',
                    'empty_label' => __('Aucun (vision globale)'),
                    'options' => $projetOptions,
                    'url' => $projetActifUrl,
                    'payload' => ['groupe_id' => (int) $summary['groupe_id']],
                    'title' => __('Projet Actif par défaut chez les apprenants de ce groupe'),
                ],
                [
                    'type' => 'link',
                    'label' => __('Paramétrer'),
                    'icon' => 'fas fa-cog',
                    'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                    'url' => $this->safeRoute('widgetUtilisateurs.groupeDashboard.index', ['groupe_id' => $summary['groupe_id']]) ?? '#',
                ],
            ];

            if (!empty($summary['first_apprenant_id'])) {
                $actionItems[] = [
                    'type' => 'link',
                    'label' => __('Aperçu'),
                    'icon' => 'fas fa-eye',
                    'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                    'url' => $this->safeRoute('widgetUtilisateurs.index', [
                        'apprenant_id' => $summary['first_apprenant_id'],
                        'groupe_id' => $summary['groupe_id'],
                    ]) ?? '#',
                ];
            }

            $filterParams = ['groupe_id' => $summary['groupe_id']];
            if ($hasProjetActif) {
                $filterParams['projet_id'] = $summary['projet_actif_id'];
            }
            $actionItems[] = [
                'type' => 'link',
                'label' => __('Filtrer'),
                'icon' => 'fas fa-filter',
                'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                'url' => $this->safeRoute('widgetUtilisateurs.index', $filterParams) ?? '#',
            ];

            $rows[] = [
                $stackCell,
                [
                    'type' => 'actions',
                    'items' => $actionItems,
                ],
            ];

            $rowClasses[$index] = ($hasProjetActif && (int) $summary['missing_rp_count'] > 0) ? 'aui-table-row-warning' : '';
            $tags = [];
            if (!$hasProjetActif) {
                $tags[] = 'sans_projet_actif';
            }
            if ((int) $summary['obligatoires_count'] > 0) {
                $tags[] = 'obligatoires';
            }
            $rowFilters[$index] = $tags;
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'indicators' => [
                ['label' => __('Groupes'), 'value' => count($rows), 'bg' => '#e9ecef', 'color' => '#212529', 'filter_key' => 'all'],
                ['label' => __('Sans projet actif'), 'value' => $withoutProjetActif, 'bg' => $withoutProjetActif > 0 ? '#ffc107' : '#28a745', 'color' => $withoutProjetActif > 0 ? '#212529' : '#ffffff', 'filter_key' => 'sans_projet_actif'],
                ['label' => __('Obligatoires'), 'value' => $totalObligatoires, 'bg' => '#007bff', 'color' => '#ffffff', 'filter_key' => 'obligatoires'],
            ],
            'columns' => [__('Groupe & État'), __('Projet actif & Actions')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
            'row_filters' => $rowFilters,
            'link' => $this->defaultCrudRoute(),
        ]);
    }
}
