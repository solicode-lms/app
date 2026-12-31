<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 3 Responsable de Formation — Audit Externe Hors IA & Synthèse Formateurs.
 */
class RespAuditHorsIaKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CentrePilotageStatsProvider::KEY; }
    public function targetWidgets(): array { return ['RespAuditHorsIaWidget']; }
    public function defaultName(): string { return 'Audit Externe & Formateurs'; }
    public function defaultLabel(): string { return 'Attente Live Coding N2, taux de rattrapage et validations formateurs'; }
    public function defaultIcon(): string { return 'fas fa-shield-alt'; }
    public function defaultColorHex(): string { return '#f59e0b'; }
    public function defaultColorReference(): ?string { return 'warning'; }
    public function defaultOrder(): int { return 3; }
    public function defaultRoles(): array { return [Role::RESPONSABLE_FORMATION_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $waitMin = $s['attente_lc_n2_minutes'] ?? null;
        $rat = $s['taux_rattrapage_pct'] ?? null;
        $vals = (int) ($s['validations_formateurs_total'] ?? 0);

        return [
            'count' => $vals,
            'display_value' => $waitMin !== null ? self::formatDureeMinutes((int) $waitMin) : '—',
            'subtitle' => __('Attente moy. Live Coding'),
            'metrics' => [
                ['label' => __('Taux rattrapage'), 'value' => $rat !== null ? ($rat . ' %') : '—', 'tone' => 'warning'],
                ['label' => __('Validations formateurs'), 'value' => (string) $vals, 'tone' => 'success'],
            ],
        ];
    }
}
