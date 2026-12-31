<?php

namespace Modules\PkgWidgets\Widgets\Pilotage;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget W-18 (Responsable de Formation) : Contrôleur de Complétude & Export PV d'EFM.
 */
class RespPvEfmControleWidget extends AbstractWidget
{
    public function defaultName(): string { return "Contrôle Complétude PV d'EFM"; }
    public function defaultLabel(): string { return 'Statut Complet / Incomplet par Module et Groupe avant export officiel'; }
    public function defaultIcon(): string { return 'fas fa-file-signature'; }
    public function defaultColorHex(): string { return '#10b981'; }
    public function defaultColorReference(): ?string { return 'success'; }
    public function defaultType(): WidgetTypeEnum { return WidgetTypeEnum::TABLE; }
    public function defaultSection(): WidgetSectionEnum { return WidgetSectionEnum::PROGRESSION; }
    public function defaultOrder(): int { return 8; }
    public function defaultRoles(): array { return [Role::RESPONSABLE_FORMATION_ROLE]; }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        try {
            $stat = app(StatEngine::class)->resolve(
                CentrePilotageStatsProvider::KEY,
                $this->buildStatScope($user, $context)
            );
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $items = $stat->payload['pv_modules'] ?? [];
        if (empty($items)) {
            return WidgetDataResult::aucunEnregistrement(__("Aucun PV d'EFM à contrôler sur ce périmètre."));
        }

        $exportUrl = $this->safeAuthorizedRoute($user, 'bordereauxOfficiels.index');
        $rows = [];
        $rowFilters = [];
        $incompletCount = 0;

        foreach ($items as $item) {
            $isComplete = !empty($item['is_complete']);
            if (!$isComplete) {
                $incompletCount++;
            }

            $badges = [
                ['type' => 'badge', 'value' => $item['groupe_code'], 'bg' => 'secondary'],
                ['type' => 'badge', 'value' => $isComplete ? __('Complet') : __('Incomplet (:n manquantes)', ['n' => $item['missing_notes']]), 'bg' => $isComplete ? 'success' : 'danger'],
            ];

            $actions = [];
            if ($isComplete && $exportUrl) {
                $actions[] = [
                    'type' => 'link',
                    'label' => __('Exporter PV'),
                    'icon' => 'fas fa-file-export',
                    'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                    'url' => $exportUrl,
                ];
            }

            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $item['module_nom'],
                    'badges' => $badges,
                    'subtitle' => __(':n apprenants', ['n' => $item['total_apprenants']]),
                ],
                [
                    'type' => 'actions',
                    'items' => $actions,
                ],
            ];
            $rowFilters[] = [$isComplete ? 'complet' : 'incomplet'];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'has_actions_to_do' => $incompletCount > 0,
            'columns' => [__('Module × Groupe'), __('Actions')],
            'rows' => $rows,
            'row_filters' => $rowFilters,
            'indicators' => [
                ['label' => __('Tous'), 'value' => count($rows), 'bg' => 'secondary', 'filter_key' => 'all'],
                ['label' => __('Incomplets'), 'value' => $incompletCount, 'bg' => 'danger', 'filter_key' => 'incomplet'],
                ['label' => __('Complets'), 'value' => count($rows) - $incompletCount, 'bg' => 'success', 'filter_key' => 'complet'],
            ],
            'link' => $exportUrl,
        ]);
    }
}
