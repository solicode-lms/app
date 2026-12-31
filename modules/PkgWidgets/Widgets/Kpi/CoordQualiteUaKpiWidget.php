<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CoordReferentielStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 4 Coordinateur Pédagogique — Qualité & Couverture Référentiel UA.
 */
class CoordQualiteUaKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CoordReferentielStatsProvider::KEY; }
    public function targetWidgets(): array { return ['UaNonAligneeWidget']; }
    public function defaultName(): string { return 'Qualité Référentiel UA'; }
    public function defaultLabel(): string { return 'UA non alignées et taux de couverture du référentiel'; }
    public function defaultIcon(): string { return 'fas fa-puzzle-piece'; }
    public function defaultColorHex(): string { return '#fd7e14'; }
    public function defaultColorReference(): ?string { return 'orange'; }
    public function defaultOrder(): int { return 4; }
    public function defaultRoles(): array { return [Role::COORDINATEUR_PEDAGOGIQUE_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $nonAlignees = (int) ($s['ua_non_alignees'] ?? 0);
        $couverture = (float) ($s['ua_couverture_pct'] ?? 0.0);
        $total = (int) ($s['ua_total'] ?? 0);

        return [
            'count' => $nonAlignees,
            'display_value' => $couverture . ' %',
            'subtitle' => __('Couverture UA alignées'),
            'metrics' => [
                ['label' => __('UA non alignées'), 'value' => (string) $nonAlignees, 'tone' => $nonAlignees > 0 ? 'warning' : 'success'],
                ['label' => __('Total UA référentiel'), 'value' => (string) $total, 'tone' => 'muted'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'uniteApprentissages.index'),
        ];
    }
}
