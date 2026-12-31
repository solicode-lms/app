<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\ApprenantDashboardStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 4 Apprenant — Aide & Compétences.
 */
class ApprenantAideValidationKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return ApprenantDashboardStatsProvider::KEY; }
    public function targetWidgets(): array { return ['RemediationBlocageWidget']; }
    public function defaultName(): string { return 'Aide & Compétences'; }
    public function defaultLabel(): string { return "Demandes d'aide, révisions et niveau de compétences"; }
    public function defaultIcon(): string { return 'fas fa-graduation-cap'; }
    public function defaultColorHex(): string { return '#f59e0b'; }
    public function defaultColorReference(): ?string { return 'warning'; }
    public function defaultOrder(): int { return 4; }
    public function defaultRoles(): array { return [Role::APPRENANT_ROLE]; }

    protected function isScopeAllowed(array $resolvedScope): bool
    {
        return $resolvedScope['is_apprenant'];
    }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $aide = (int) ($s['besoin_aide_count'] ?? 0);
        $rev = (int) ($s['revision_count'] ?? 0);
        $comp = $s['competences_pct'] ?? null;

        return [
            'count' => $aide + $rev,
            'display_value' => $comp !== null ? ($comp . ' %') : ($s['taches_validees_count'] . ' ✓'),
            'subtitle' => $comp !== null ? __('Compétences acquises') : __('Tâches validées'),
            'metrics' => [
                ['label' => __("Besoin d'aide"), 'value' => (string) $aide, 'tone' => $aide > 0 ? 'danger' : 'muted'],
                ['label' => __('Révisions'), 'value' => (string) $rev, 'tone' => $rev > 0 ? 'warning' : 'success'],
            ],
        ];
    }
}
