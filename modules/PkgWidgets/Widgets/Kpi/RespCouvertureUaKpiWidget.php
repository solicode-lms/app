<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 1 Responsable de Formation — Couverture & Réalisation UA du Centre.
 */
class RespCouvertureUaKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CentrePilotageStatsProvider::KEY; }
    public function targetWidgets(): array { return ['RespCouvertureUaWidget']; }
    public function defaultName(): string { return 'Couverture & Réalisation UA'; }
    public function defaultLabel(): string { return 'Taux d’affectation et de réalisation des UA existantes du centre'; }
    public function defaultIcon(): string { return 'fas fa-layer-group'; }
    public function defaultColorHex(): string { return '#4f46e5'; }
    public function defaultColorReference(): ?string { return 'indigo'; }
    public function defaultOrder(): int { return 1; }
    public function defaultRoles(): array { return [Role::RESPONSABLE_FORMATION_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $aff = $s['ua_affectees_pct'] ?? null;
        $real = $s['ua_realisation_pct'] ?? null;

        return [
            'count' => (int) ($s['ua_total'] ?? 0),
            'display_value' => $aff !== null ? ($aff . ' %') : '—',
            'subtitle' => __('UA existantes affectées (centre)'),
            'metrics' => [
                ['label' => __('Réalisation UA'), 'value' => $real !== null ? ($real . ' %') : '—', 'tone' => 'info'],
                ['label' => __('Total UA référentiel'), 'value' => (string) ($s['ua_total'] ?? 0), 'tone' => 'muted'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'realisationUas.index'),
        ];
    }
}
