<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\AssiduiteStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 2 Surveillant Général — À vérifier / Non validés.
 */
class SurveillantNonValidesKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return AssiduiteStatsProvider::KEY; }
    public function targetWidgets(): array { return ['AbsentsJourWidget']; }
    public function defaultName(): string { return 'À vérifier / Non validés'; }
    public function defaultLabel(): string { return 'Confirmations apprenants à vérifier et en attente'; }
    public function defaultIcon(): string { return 'fas fa-user-clock'; }
    public function defaultColorHex(): string { return '#f59e0b'; }
    public function defaultColorReference(): ?string { return 'warning'; }
    public function defaultOrder(): int { return 2; }
    public function defaultRoles(): array { return [Role::SURVEILLANT_GENERAL_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $nonVal = (int) ($s['non_valides_total'] ?? 0);

        return [
            'count' => $nonVal,
            'display_value' => (string) $nonVal,
            'subtitle' => __('Présences non validées'),
            'metrics' => [
                ['label' => __('À vérifier'), 'value' => (string) ($s['a_verifier_count'] ?? 0), 'tone' => 'warning'],
                ['label' => __('En attente'), 'value' => (string) ($s['en_attente_count'] ?? 0), 'tone' => 'muted'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'presences.index'),
        ];
    }
}
