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
 * Widget W-16 (Responsable de Formation) : Couverture & Réalisation des UA existantes par Module / Filière.
 */
class RespCouvertureUaWidget extends AbstractWidget
{
    public function defaultName(): string { return 'Couverture & Réalisation UA (Centre)'; }
    public function defaultLabel(): string { return 'Comparatif par module des UA affectées et réalisées (masse horaire indicative)'; }
    public function defaultIcon(): string { return 'fas fa-layer-group'; }
    public function defaultColorHex(): string { return '#4f46e5'; }
    public function defaultColorReference(): ?string { return 'indigo'; }
    public function defaultType(): WidgetTypeEnum { return WidgetTypeEnum::TABLE; }
    public function defaultSection(): WidgetSectionEnum { return WidgetSectionEnum::PROGRESSION; }
    public function defaultOrder(): int { return 5; }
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

        $items = $stat->payload['couverture_modules'] ?? [];
        if (empty($items)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune UA existante rattachée aux modules sur ce périmètre.'));
        }

        $rows = [];
        $rowFilters = [];
        foreach ($items as $item) {
            $affPct = (float) ($item['ua_affectees_pct'] ?? 0);
            $realPct = $item['ua_realisation_pct'];
            $isGap = $affPct < 100.0;

            $badges = [
                ['type' => 'badge', 'value' => (string) $item['filiere_code'], 'bg' => 'secondary'],
                ['type' => 'badge', 'value' => $item['ua_affectees'] . ' / ' . $item['ua_total'] . ' UA (' . $affPct . '%)', 'bg' => $isGap ? 'warning' : 'success'],
            ];
            if ($realPct !== null) {
                $badges[] = ['type' => 'badge', 'value' => __('Réalisées : :p%', ['p' => $realPct]), 'bg' => 'info'];
            }

            $subtitle = !empty($item['masse_horaire'])
                ? __('Masse horaire indicative : :h h', ['h' => $item['masse_horaire']])
                : null;

            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $item['module_nom'],
                    'badges' => $badges,
                    'subtitle' => $subtitle,
                ],
                [
                    'type' => 'badge',
                    'value' => $isGap ? __('À compléter') : __('Couvert'),
                    'bg' => $isGap ? 'warning' : 'success',
                ],
            ];
            $rowFilters[] = [$isGap ? 'gap' : 'ok'];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'has_actions_to_do' => in_array(['gap'], $rowFilters, true),
            'columns' => [__('Module & Couverture UA'), __('Statut')],
            'rows' => $rows,
            'row_filters' => $rowFilters,
            'indicators' => [
                ['label' => __('Modules'), 'value' => count($rows), 'bg' => 'secondary', 'filter_key' => 'all'],
                ['label' => __('Incomplets'), 'value' => count(array_filter($rowFilters, fn ($f) => in_array('gap', $f, true))), 'bg' => 'warning', 'filter_key' => 'gap'],
                ['label' => __('Couverts'), 'value' => count(array_filter($rowFilters, fn ($f) => in_array('ok', $f, true))), 'bg' => 'success', 'filter_key' => 'ok'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'realisationUas.index'),
        ]);
    }
}
