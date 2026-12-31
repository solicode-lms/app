<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\AssiduiteStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 4 Surveillant Général — Taux d'assiduité & Créneau actif.
 */
class SurveillantTauxAssiduiteKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return AssiduiteStatsProvider::KEY; }
    public function targetWidgets(): array { return ['AbsentsJourWidget', 'SeancesNonFermeesWidget']; }
    public function defaultName(): string { return "Taux d'assiduité"; }
    public function defaultLabel(): string { return "Pourcentage d'assiduité validée et créneau de séance actif"; }
    public function defaultIcon(): string { return 'fas fa-percentage'; }
    public function defaultColorHex(): string { return '#10b981'; }
    public function defaultColorReference(): ?string { return 'success'; }
    public function defaultOrder(): int { return 4; }
    public function defaultRoles(): array { return [Role::SURVEILLANT_GENERAL_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $taux = $s['taux_assiduite_pct'] ?? null;

        return [
            'count' => $taux !== null ? (int) round((float) $taux) : 0,
            'display_value' => $taux !== null ? ($taux . ' %') : '—',
            'subtitle' => __('Assiduité du jour'),
            'metrics' => [
                ['label' => __('Créneau actif'), 'value' => (string) ($s['creneau_actif_label'] ?? '—'), 'tone' => 'info'],
            ],
        ];
    }
}
