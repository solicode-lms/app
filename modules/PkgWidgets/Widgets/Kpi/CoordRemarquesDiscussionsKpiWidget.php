<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\CoordReferentielStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 3 Coordinateur Pédagogique — Remarques & Discussions ouvertes (Session, UA, Tutoriel).
 */
class CoordRemarquesDiscussionsKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string { return CoordReferentielStatsProvider::KEY; }
    public function targetWidgets(): array { return ['RemarquesReferentielWidget']; }
    public function defaultName(): string { return 'Remarques & Discussions'; }
    public function defaultLabel(): string { return 'Remarques ouvertes sur Sessions, UA et Tutoriels'; }
    public function defaultIcon(): string { return 'fas fa-comments'; }
    public function defaultColorHex(): string { return '#f59e0b'; }
    public function defaultColorReference(): ?string { return 'warning'; }
    public function defaultOrder(): int { return 3; }
    public function defaultRoles(): array { return [Role::COORDINATEUR_PEDAGOGIQUE_ROLE]; }

    protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array
    {
        $s = $result->payload['summary'] ?? [];
        $open = (int) ($s['discussions_open_total'] ?? 0);
        $sess = (int) ($s['discussions_session_count'] ?? 0);
        $ua = (int) ($s['discussions_ua_count'] ?? 0);
        $tuto = (int) ($s['discussions_tuto_count'] ?? 0);
        $reunions = (int) ($s['reunions_demandees_count'] ?? 0);

        return [
            'count' => $open,
            'display_value' => (string) $open,
            'subtitle' => __('À traiter (Session / UA / Tuto)'),
            'metrics' => [
                ['label' => __('Session / UA / Tuto'), 'value' => "{$sess} / {$ua} / {$tuto}", 'tone' => $open > 0 ? 'warning' : 'muted'],
                ['label' => __('Réunions demandées'), 'value' => (string) $reunions, 'tone' => $reunions > 0 ? 'danger' : 'muted'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'discussions.index'),
        ];
    }
}
