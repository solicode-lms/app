<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\ApprenantDashboardStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 3 Apprenant — Mon Projet & Tâches.
 */
class ApprenantProgressionKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return ApprenantDashboardStatsProvider::KEY; }
    public function targetWidgets(): array { return ['TachesEnCoursWidget']; }
    public function defaultName(): string { return 'Mon Projet & Tâches'; }
    public function defaultLabel(): string { return 'Avancement du projet actif et tâches restantes'; }
    public function defaultIcon(): string { return 'fas fa-tasks'; }
    public function defaultColorHex(): string { return '#10b981'; }
    public function defaultColorReference(): ?string { return 'success'; }
    public function defaultOrder(): int { return 3; }
    public function defaultRoles(): array { return [Role::APPRENANT_ROLE]; }

    protected function isScopeAllowed(array $resolvedScope): bool
    {
        return $resolvedScope['is_apprenant'];
    }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $pct = (int) ($s['projet_progression_pct'] ?? 0);
        $restantes = (int) ($s['taches_restantes_count'] ?? 0);
        $deadline = $s['projet_deadline'] ?? '—';
        $titre = Str::limit((string) ($s['projet_titre'] ?? '—'), 28);

        return [
            'count' => $pct,
            'display_value' => $pct . ' %',
            'subtitle' => $titre,
            'metrics' => [
                ['label' => __('Tâches restantes'), 'value' => (string) $restantes, 'tone' => $restantes > 0 ? 'info' : 'success'],
                ['label' => __('Échéance'), 'value' => (string) $deadline, 'tone' => 'muted'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'realisationProjets.index'),
        ];
    }
}
