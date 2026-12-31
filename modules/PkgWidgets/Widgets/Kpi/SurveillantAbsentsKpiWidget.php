<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\AssiduiteStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 1 Surveillant Général — Absents du jour (strictement Assiduité, zéro pédagogie).
 */
class SurveillantAbsentsKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return AssiduiteStatsProvider::KEY; }
    public function targetWidgets(): array { return ['AbsentsJourWidget']; }
    public function defaultName(): string { return 'Absents du jour'; }
    public function defaultLabel(): string { return 'Absents confirmés sur les séances du jour'; }
    public function defaultIcon(): string { return 'fas fa-user-times'; }
    public function defaultColorHex(): string { return '#dc3545'; }
    public function defaultColorReference(): ?string { return 'danger'; }
    public function defaultOrder(): int { return 1; }
    public function defaultRoles(): array { return [Role::SURVEILLANT_GENERAL_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $abs = (int) ($s['absents_confirmes'] ?? 0);
        $tot = (int) ($s['total_convoques'] ?? 0);

        return [
            'count' => $abs,
            'display_value' => $abs . ' / ' . $tot,
            'subtitle' => __('Absents / Convoqués'),
            'metrics' => [
                ['label' => __('Présents confirmés'), 'value' => (string) ($s['presents_confirmes'] ?? 0), 'tone' => 'success'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'presences.index'),
        ];
    }
}
