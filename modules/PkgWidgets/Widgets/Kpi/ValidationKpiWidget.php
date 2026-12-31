<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\ValidationStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 3 Formateur — Validation (Tâches en attente de validation).
 */
class ValidationKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string
    {
        return ValidationStatsProvider::KEY;
    }

    public function targetWidgets(): array
    {
        return ['TachesAEvaluerWidget'];
    }

    public function defaultName(): string
    {
        return 'Validation';
    }

    public function defaultLabel(): string
    {
        return 'Tâches en attente de validation';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-clipboard-check';
    }

    public function defaultColorHex(): string
    {
        return '#f59e0b';
    }

    public function defaultColorReference(): ?string
    {
        return 'warning';
    }

    public function defaultOrder(): int
    {
        return 3;
    }

    public function defaultRoles(): array
    {
        return [Role::FORMATEUR_ROLE];
    }

    protected function isScopeAllowed(array $resolvedScope): bool
    {
        return !$resolvedScope['is_apprenant'];
    }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $total = (int) ($s['total'] ?? 0);
        $p1 = (int) ($s['p1_count'] ?? 0);
        $p2 = (int) ($s['p2_count'] ?? 0);
        $over48h = (int) ($s['over_48h_count'] ?? 0);

        return [
            'count' => $total,
            'display_value' => (string) $total,
            'subtitle' => __('En attente de validation'),
            'metrics' => [
                [
                    'label' => __('Priorité 1 / 2'),
                    'value' => $p1 . ' / ' . $p2,
                    'tone' => $p1 > 0 ? 'warning' : 'muted',
                ],
                [
                    'label' => __('Retard > 48h séance'),
                    'value' => (string) $over48h,
                    'tone' => $over48h > 0 ? 'danger' : 'success',
                ],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'realisationTaches.index'),
        ];
    }
}
