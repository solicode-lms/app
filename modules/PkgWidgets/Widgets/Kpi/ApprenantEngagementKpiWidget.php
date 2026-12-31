<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\ApprenantDashboardStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 1 Apprenant — Mon Engagement (Présence du jour & tâches en cours).
 */
class ApprenantEngagementKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return ApprenantDashboardStatsProvider::KEY; }
    public function targetWidgets(): array { return ['TachesEnCoursWidget', 'AbsentsJourWidget']; }
    public function defaultName(): string { return 'Mon Engagement'; }
    public function defaultLabel(): string { return 'Présence du jour et tâches actuellement en cours'; }
    public function defaultIcon(): string { return 'fas fa-user-check'; }
    public function defaultColorHex(): string { return '#0ea5e9'; }
    public function defaultColorReference(): ?string { return 'info'; }
    public function defaultOrder(): int { return 1; }
    public function defaultRoles(): array { return [Role::APPRENANT_ROLE]; }

    protected function isScopeAllowed(array $resolvedScope): bool
    {
        return $resolvedScope['is_apprenant'];
    }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $presence = (string) ($s['presence_label'] ?? '—');
        $presenceCode = (string) ($s['presence_code'] ?? '');
        $enCours = (int) ($s['taches_en_cours_count'] ?? 0);
        $horsCadre = !empty($s['is_hors_cadre']);

        return [
            'count' => $enCours,
            'display_value' => $presence,
            'subtitle' => __('Présence séance du jour'),
            'metrics' => [
                ['label' => __('Tâches en cours'), 'value' => (string) $enCours, 'tone' => $enCours === 1 ? 'success' : 'warning'],
                ['label' => __('Cadre travail'), 'value' => $horsCadre ? __('Hors cadre') : __('Conforme'), 'tone' => $horsCadre ? 'warning' : 'success'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'realisationTaches.index'),
        ];
    }
}
