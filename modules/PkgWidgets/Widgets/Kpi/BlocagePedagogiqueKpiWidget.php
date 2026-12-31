<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\BlocageStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 4 Formateur — Blocage pédagogique (Apprenants en BESOIN_AIDE / suivis ouverts).
 */
class BlocagePedagogiqueKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string
    {
        return BlocageStatsProvider::KEY;
    }

    public function targetWidgets(): array
    {
        return ['RemediationBlocageWidget'];
    }

    public function defaultName(): string
    {
        return 'Blocage pédagogique';
    }

    public function defaultLabel(): string
    {
        return "Apprenants en besoin d'aide ou accompagnement ouvert";
    }

    public function defaultIcon(): string
    {
        return 'fas fa-hands-helping';
    }

    public function defaultColorHex(): string
    {
        return '#dc3545';
    }

    public function defaultColorReference(): ?string
    {
        return 'danger';
    }

    public function defaultOrder(): int
    {
        return 4;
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
        $distinctApprenants = (int) ($s['distinct_apprenants_count'] ?? 0);
        $demandes = (int) ($s['demande_count'] ?? 0);
        $autos = (int) ($s['auto_count'] ?? 0);

        return [
            'count' => $distinctApprenants,
            'display_value' => (string) $distinctApprenants,
            'subtitle' => __('Apprenants bloqués'),
            'metrics' => [
                [
                    'label' => __("Demandes d'aide"),
                    'value' => (string) $demandes,
                    'tone' => $demandes > 0 ? 'warning' : 'muted',
                ],
                [
                    'label' => __('Auto post-Live Coding'),
                    'value' => (string) $autos,
                    'tone' => $autos > 0 ? 'danger' : 'muted',
                ],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'suiviAccompagnements.index'),
        ];
    }
}
