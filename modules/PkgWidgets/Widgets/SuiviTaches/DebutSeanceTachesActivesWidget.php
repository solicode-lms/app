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
        return 'Contrôle en début de séance que chaque apprenant sur projet actif possède exactement 1 tâche IN_PROGRESS (signale 0 ou >1).';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Apprenants sur projets actifs avec count(workflow = IN_PROGRESS) != 1';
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
            $rowClasses[$index] = $isMulti ? 'table-warning' : '';

            $badge = $isMulti
                ? ['type' => 'badge', 'value' => $item['in_progress_count'] . ' tâches en cours', 'bg' => '#fd7e14', 'color' => '#ffffff']
                : ['type' => 'badge', 'value' => '0 tâche en cours', 'bg' => '#dc3545', 'color' => '#ffffff'];

            $actionCell = '—';
            if (!$isMulti && $item['fallback_statut'] === 'ABSENT' && !empty($item['fallback_tache_id'])) {
                $actionCell = [
                    'type' => 'action',
                    'label' => __('Reprendre en cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'btn btn-xs btn-outline-primary',
                    'url' => route('realisationTaches.reprendreDepuisAbsent', ['id' => $item['fallback_tache_id']]),
                ];
            } elseif (!empty($item['taches_titles'])) {
                $actionCell = implode(', ', array_slice($item['taches_titles'], 0, 2));
            }

            $rows[] = [
                $item['apprenant_nom'],
                $item['projet_titre'],
                $badge,
                $actionCell,
            ];
        }

        return WidgetDataResult::disponible([
            'count' => $stats['anomalies_count'],
            'columns' => [__('Apprenant'), __('Projet'), __('Anomalie'), __('Action / Tâches')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
        ]);
    }
}
