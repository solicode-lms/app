<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\EngagementStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgAutorisation\Models\User;

/**
 * KPI 1 Formateur — Engagement (En cours de travail, Absents, Hors cadre).
 */
class EngagementKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string
    {
        return EngagementStatsProvider::KEY;
    }

    public function targetWidgets(): array
    {
        return ['ActiviteGroupeSeanceWidget', 'AbsentsJourWidget'];
    }

    public function defaultName(): string
    {
        return 'Engagement';
    }

    public function defaultLabel(): string
    {
        return 'Apprenants en travail, absents et hors cadre';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-users';
    }

    public function defaultColorHex(): string
    {
        return '#0ea5e9';
    }

    public function defaultColorReference(): ?string
    {
        return 'info';
    }

    public function defaultOrder(): int
    {
        return 1;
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
        $enTravail = (int) ($s['en_travail_count'] ?? 0);
        $absents = (int) ($s['absents_count'] ?? 0);
        $horsCadre = (int) ($s['hors_cadre_count'] ?? 0);
        $totalNonAbsents = (int) ($s['total_non_absents'] ?? 0);

        return [
            'count' => $enTravail,
            'display_value' => $enTravail . ' / ' . $totalNonAbsents,
            'subtitle' => __('En cours de travail'),
            'metrics' => [
                [
                    'label' => __('Absents'),
                    'value' => (string) $absents,
                    'tone' => $absents > 0 ? 'danger' : 'muted',
                ],
                [
                    'label' => __('Hors cadre'),
                    'value' => (string) $horsCadre,
                    'tone' => $horsCadre > 0 ? 'warning' : 'success',
                ],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'realisationTaches.index'),
        ];
    }
}
