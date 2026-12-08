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
 * Widget W-04 : File d'évaluation réelle (TO_APPROVE + EN_EVALUATION, sans VALIDE_INTERMEDIAIRE).
 */
class TachesAEvaluerWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'File d’évaluation (TO_APPROVE / EN_EVALUATION)';
    }

    public function defaultLabel(): string
    {
        return 'Tâches à évaluer';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Liste la file réelle des tâches à évaluer (TO_APPROVE et EN_EVALUATION), en excluant strictement les tâches VALIDE_INTERMEDIAIRE.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Tâches en TO_APPROVE ou EN_EVALUATION triées par attente décroissante (alerte >= 48h)';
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
            Role::ADMIN_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $isGlobal = $user->hasAnyRole([Role::ADMIN_ROLE, 'root', Role::EVALUATEUR_ROLE]);
        $formateurId = $isGlobal ? null : $user->formateur?->id;

        if (!$isGlobal && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour charger la file d’évaluation.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $stats = app(RealisationTacheService::class)->getTachesAEvaluer($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($stats['total'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche en attente d’évaluation.'));
        }

        $rows = [];
        $rowClasses = [];

        foreach ($stats['items'] as $index => $item) {
            $rowClasses[$index] = $item['is_over_48h'] ? 'table-danger' : '';

            $statutBadge = $item['statut_code'] === 'EN_EVALUATION'
                ? ['type' => 'badge', 'value' => 'En évaluation', 'bg' => '#6f42c1', 'color' => '#ffffff']
                : ['type' => 'badge', 'value' => 'À évaluer', 'bg' => '#17a2b8', 'color' => '#ffffff'];

            $attenteCell = $item['is_over_48h']
                ? ['type' => 'badge', 'value' => $item['wait_hours'] . 'h (> 48h)', 'bg' => '#dc3545', 'color' => '#ffffff']
                : $item['wait_hours'] . 'h';

            $actionCell = $item['statut_code'] === 'TO_APPROVE'
                ? [
                    'type' => 'action',
                    'label' => __('Passer en évaluation'),
                    'icon' => 'fas fa-play',
                    'class' => 'btn btn-xs btn-outline-primary',
                    'url' => route('realisationTaches.passerEnEvaluation', ['id' => $item['id']]),
                ]
                : [
                    'type' => 'link',
                    'label' => __('Ouvrir'),
                    'url' => route('realisationTaches.index', ['contextKey' => 'realisationTache.index', 'action' => 'edit', 'id' => $item['id']]),
                ];

            $rows[] = [
                $item['apprenant_nom'],
                $item['tache_titre'],
                $statutBadge,
                $attenteCell,
                $actionCell,
            ];
        }

        return WidgetDataResult::disponible([
            'count' => $stats['total'],
            'columns' => [__('Apprenant'), __('Tâche'), __('État'), __('Attente'), __('Action')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
        ]);
    }
}
