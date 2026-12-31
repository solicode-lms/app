<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CoordReferentielStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 1 Coordinateur Pédagogique — Validation des Sessions (V1) & Propositions.
 */
class CoordSessionsValidationKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CoordReferentielStatsProvider::KEY; }
    public function targetWidgets(): array { return ['GroupesSuiviSessionsWidget']; }
    public function defaultName(): string { return 'Validation des Sessions (V1)'; }
    public function defaultLabel(): string { return 'Sessions prêtes vs en attente de validation formateurs'; }
    public function defaultIcon(): string { return 'fas fa-route'; }
    public function defaultColorHex(): string { return '#4f46e5'; }
    public function defaultColorReference(): ?string { return 'indigo'; }
    public function defaultOrder(): int { return 1; }
    public function defaultRoles(): array { return [Role::COORDINATEUR_PEDAGOGIQUE_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $validated = (int) ($s['sessions_v1_validated'] ?? 0);
        $total = (int) ($s['sessions_total'] ?? 0);
        $pending = (int) ($s['sessions_pending_v1'] ?? 0);
        $propositions = (int) ($s['propositions_pending'] ?? 0);

        return [
            'count' => $pending,
            'display_value' => $validated . ' / ' . $total,
            'subtitle' => __('Sessions validées (V1)'),
            'metrics' => [
                ['label' => __('En attente V1'), 'value' => (string) $pending, 'tone' => $pending > 0 ? 'warning' : 'success'],
                ['label' => __('Propositions étapes'), 'value' => (string) $propositions, 'tone' => $propositions > 0 ? 'info' : 'muted'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'sessionFormations.index'),
        ];
    }
}
