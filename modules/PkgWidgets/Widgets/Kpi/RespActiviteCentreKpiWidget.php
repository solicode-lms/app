<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 2 Responsable de Formation — Santé & Activité Globale du Centre.
 */
class RespActiviteCentreKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CentrePilotageStatsProvider::KEY; }
    public function targetWidgets(): array { return ['ActiviteGroupeSeanceWidget']; }
    public function defaultName(): string { return 'Santé & Activité du Centre'; }
    public function defaultLabel(): string { return 'Taux d’apprenants actifs en tâche et alertes sans tâche >= 30 min'; }
    public function defaultIcon(): string { return 'fas fa-heartbeat'; }
    public function defaultColorHex(): string { return '#0ea5e9'; }
    public function defaultColorReference(): ?string { return 'info'; }
    public function defaultOrder(): int { return 2; }
    public function defaultRoles(): array { return [Role::RESPONSABLE_FORMATION_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $taux = $s['taux_activite_centre_pct'] ?? null;
        $hc = (int) ($s['apprenants_hors_cadre'] ?? 0);
        $abs = (int) ($s['apprenants_absents'] ?? 0);

        return [
            'count' => $hc,
            'display_value' => $taux !== null ? ($taux . ' %') : '—',
            'subtitle' => __('Apprenants actifs en tâche'),
            'metrics' => [
                ['label' => __('Hors cadre (>= 30m / multi)'), 'value' => (string) $hc, 'tone' => $hc > 0 ? 'warning' : 'success'],
                ['label' => __('Absents aujourd’hui'), 'value' => (string) $abs, 'tone' => $abs > 0 ? 'danger' : 'muted'],
            ],
        ];
    }
}
