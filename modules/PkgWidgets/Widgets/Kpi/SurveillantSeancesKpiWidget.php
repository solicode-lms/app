<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\AssiduiteStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 3 Surveillant Général — Séances non clôturées.
 */
class SurveillantSeancesKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return AssiduiteStatsProvider::KEY; }
    public function targetWidgets(): array { return ['SeancesNonFermeesWidget']; }
    public function defaultName(): string { return 'Séances non clôturées'; }
    public function defaultLabel(): string { return 'Séances ouvertes du jour et retards de clôture > 24h'; }
    public function defaultIcon(): string { return 'fas fa-door-open'; }
    public function defaultColorHex(): string { return '#fd7e14'; }
    public function defaultColorReference(): ?string { return 'orange'; }
    public function defaultOrder(): int { return 3; }
    public function defaultRoles(): array { return [Role::SURVEILLANT_GENERAL_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $tot = (int) ($s['seances_non_cloturees_total'] ?? 0);
        $retard = (int) ($s['seances_retard_24h'] ?? 0);

        return [
            'count' => $tot,
            'display_value' => (string) $tot,
            'subtitle' => __('Séances ouvertes'),
            'metrics' => [
                ['label' => __("Aujourd'hui"), 'value' => (string) ($s['seances_ouvertes_jour'] ?? 0), 'tone' => 'info'],
                ['label' => __('Retard > 24h'), 'value' => (string) $retard, 'tone' => $retard > 0 ? 'danger' : 'success'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'seanceFormations.index'),
        ];
    }
}
