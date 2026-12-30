<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget IND-16 : Liste des projets actifs (Session = Projet) du Formateur (2 colonnes).
 */
class ProjetsActifsFormateurWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Projets actifs (Formateur)';
    }

    public function defaultLabel(): string
    {
        return 'Projets actifs du Formateur';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Liste les affectations de projets ayant au moins une réalisation de projet non terminée (DONE), avec accès rapide au filtrage du tableau de bord et aux tâches en cours.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'AffectationProjet avec >= 1 RealisationProjet != DONE (indépendamment de date_fin)';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-laptop';
    }

    public function defaultColorHex(): string
    {
        return '#0d6efd';
    }

    public function defaultColorReference(): ?string
    {
        return 'primary';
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
        return $this->safeRoute('affectationProjets.index');
    }

    public function defaultOrder(): int
    {
        return 2;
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

        $scope = $this->resolveDataScope($user);
        if ($scope['is_apprenant']) {
            return WidgetDataResult::accesInterdit();
        }
        $formateurId = $scope['formateur_id'];

        if ($scope['is_formateur'] && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour afficher les projets actifs.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $items = app(AffectationProjetService::class)->getProjetsActifsPourFormateur($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if (empty($items)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun projet actif sur ce périmètre.'));
        }

        $rows = [];
        foreach ($items as $item) {
            $badges = [
                ['type' => 'badge', 'value' => 'Cohorte : ' . $item['groupe_code'], 'bg' => '#17a2b8', 'color' => '#ffffff'],
                ['type' => 'badge', 'value' => $item['effectif_actif'] . ' actifs', 'bg' => '#6c757d', 'color' => '#ffffff'],
            ];

            $subtitle = !empty($item['tache_en_cours_titre'])
                ? __('Tâche LC : :t', ['t' => $item['tache_en_cours_titre']])
                : null;

            $filterUrl = $this->safeAuthorizedRoute($user, 'widgetUtilisateurs.index', [
                'projet_id' => $item['projet_id'],
                'groupe_id' => $item['groupe_id'],
            ]);

            $tachesUrl = $this->safeAuthorizedRoute($user, 'realisationTaches.index', [
                'contextKey' => 'realisationTache.index',
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $item['id'],
            ]);

            $actionItems = [];
            if ($filterUrl) {
                $actionItems[] = [
                    'type' => 'link',
                    'label' => __('Filtrer'),
                    'icon' => 'fas fa-filter',
                    'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                    'url' => $filterUrl,
                ];
            }
            if ($tachesUrl) {
                $actionItems[] = [
                    'type' => 'link',
                    'label' => __('Voir tâches en cours'),
                    'icon' => 'fas fa-tasks',
                    'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                    'external' => true,
                    'url' => $tachesUrl,
                ];
            }

            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $item['projet_titre'],
                    'badges' => $badges,
                    'subtitle' => $subtitle,
                ],
                [
                    'type' => 'actions',
                    'items' => $actionItems,
                ],
            ];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Projet & Groupe'), __('Actions')],
            'rows' => $rows,
            'link' => $this->defaultCrudRoute(),
        ]);
    }
}
