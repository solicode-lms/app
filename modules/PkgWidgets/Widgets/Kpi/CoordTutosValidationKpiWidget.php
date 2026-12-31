<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CoordReferentielStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 2 Coordinateur Pédagogique — Validation des Tutoriels (V2 / V3).
 */
class CoordTutosValidationKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CoordReferentielStatsProvider::KEY; }
    public function targetWidgets(): array { return ['GroupesSuiviSessionsWidget']; }
    public function defaultName(): string { return 'Validation des Tutos (V2 / V3)'; }
    public function defaultLabel(): string { return 'Tutoriels restant à relire (V2) et réaliser (V3)'; }
    public function defaultIcon(): string { return 'fas fa-check-double'; }
    public function defaultColorHex(): string { return '#0ea5e9'; }
    public function defaultColorReference(): ?string { return 'info'; }
    public function defaultOrder(): int { return 2; }
    public function defaultRoles(): array { return [Role::COORDINATEUR_PEDAGOGIQUE_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $v2 = (int) ($s['tutos_v2_pending'] ?? 0);
        $v3 = (int) ($s['tutos_v3_pending'] ?? 0);

        return [
            'count' => $v2 + $v3,
            'display_value' => (string) ($v2 + $v3),
            'subtitle' => __('Validations tutos restantes'),
            'metrics' => [
                ['label' => __('Relecture V2'), 'value' => (string) $v2, 'tone' => $v2 > 0 ? 'warning' : 'success'],
                ['label' => __('Réalisation V3'), 'value' => (string) $v3, 'tone' => $v3 > 0 ? 'info' : 'success'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'sessionFormations.index'),
        ];
    }
}
