<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 4 Responsable de Formation — Complétude PV d'EFM & Notes.
 */
class RespPvEfmCompletudeKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CentrePilotageStatsProvider::KEY; }
    public function targetWidgets(): array { return ['RespPvEfmControleWidget']; }
    public function defaultName(): string { return "Complétude PV d'EFM"; }
    public function defaultLabel(): string { return 'Modules prêts pour export officiel vs incomplets'; }
    public function defaultIcon(): string { return 'fas fa-file-signature'; }
    public function defaultColorHex(): string { return '#10b981'; }
    public function defaultColorReference(): ?string { return 'success'; }
    public function defaultOrder(): int { return 4; }
    public function defaultRoles(): array { return [Role::RESPONSABLE_FORMATION_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $complet = (int) ($s['pv_complet_count'] ?? 0);
        $incomplet = (int) ($s['pv_incomplet_count'] ?? 0);

        return [
            'count' => $incomplet,
            'display_value' => $complet . ' / ' . ($complet + $incomplet),
            'subtitle' => __('Modules×Groupes complets'),
            'metrics' => [
                ['label' => __('Incomplets (bloqués)'), 'value' => (string) $incomplet, 'tone' => $incomplet > 0 ? 'danger' : 'success'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'bordereauxOfficiels.index'),
        ];
    }
}
