<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\ApprenantDashboardStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 2 Apprenant — Live Coding & Présentation.
 */
class ApprenantLiveCodingKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return ApprenantDashboardStatsProvider::KEY; }
    public function targetWidgets(): array { return ['LiveCodingTutorielWidget']; }
    public function defaultName(): string { return 'Live Coding & Présentation'; }
    public function defaultLabel(): string { return 'Mon statut Live Coding N1/N2 et Présentations'; }
    public function defaultIcon(): string { return 'fas fa-laptop-code'; }
    public function defaultColorHex(): string { return '#4f46e5'; }
    public function defaultColorReference(): ?string { return 'indigo'; }
    public function defaultOrder(): int { return 2; }
    public function defaultRoles(): array { return [Role::APPRENANT_ROLE]; }

    protected function isScopeAllowed(array $resolvedScope): bool
    {
        return $resolvedScope['is_apprenant'];
    }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $isPresenter = !empty($s['is_presenter_n1']);
        $lcN2 = (int) ($s['pending_lc_n2_count'] ?? 0);
        $pres = (int) ($s['pending_presentation_count'] ?? 0);

        return [
            'count' => ($isPresenter ? 1 : 0) + $lcN2 + $pres,
            'display_value' => $isPresenter ? __('Présentateur') : __('Auditeur'),
            'subtitle' => __('Rôle Live Coding N1'),
            'metrics' => [
                ['label' => __('Live Coding N2'), 'value' => (string) $lcN2, 'tone' => $lcN2 > 0 ? 'warning' : 'muted'],
                ['label' => __('Présentations'), 'value' => (string) $pres, 'tone' => $pres > 0 ? 'info' : 'muted'],
            ],
        ];
    }
}
