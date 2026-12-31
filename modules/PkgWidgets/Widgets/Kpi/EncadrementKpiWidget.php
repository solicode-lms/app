<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\EncadrementStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 2 Formateur — Encadrement (Tuto #ordre·slug, Live Coding N1, attente LC N2, attente Présentation).
 */
class EncadrementKpiWidget extends AbstractStatKpiWidget
{
    public function metricKey(): string
    {
        return EncadrementStatsProvider::KEY;
    }

    public function targetWidgets(): array
    {
        return ['EncadrementTacheEnCoursWidget', 'LiveCodingTutorielWidget'];
    }

    public function defaultName(): string
    {
        return 'Encadrement';
    }

    public function defaultLabel(): string
    {
        return 'Tuto en cours, Live Coding N1/N2 & Présentations';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-chalkboard-teacher';
    }

    public function defaultColorHex(): string
    {
        return '#4f46e5';
    }

    public function defaultColorReference(): ?string
    {
        return 'indigo';
    }

    public function defaultOrder(): int
    {
        return 2;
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
        $tutoLabel = (string) ($s['tuto_label'] ?? '—');
        $lcRunning = !empty($s['lc_n1_running']);
        $lcReady = !empty($s['lc_n1_ready']);
        $lcPresenter = $s['lc_n1_presenter'] ?? null;
        $prog = $s['lc_n1_progression'] ?? null;
        $seuil = $s['lc_n1_seuil'] ?? null;

        if ($lcRunning) {
            $lcLabel = $lcPresenter ? __('En cours : :n', ['n' => $lcPresenter]) : __('En cours');
            $lcTone = 'indigo';
        } elseif ($lcReady) {
            $lcLabel = __('Prêt (seuil atteint)');
            $lcTone = 'warning';
        } elseif ($prog !== null && $seuil !== null) {
            $lcLabel = round((float) $prog) . '% / ' . (int) $seuil . '%';
            $lcTone = 'muted';
        } else {
            $lcLabel = __('Hors LC N1');
            $lcTone = 'muted';
        }

        $n2Count = (int) ($s['pending_live_coding_n2_count'] ?? 0);
        $presCount = (int) ($s['pending_presentation_count'] ?? 0);

        return [
            'count' => $n2Count + $presCount,
            'display_value' => $tutoLabel,
            'subtitle' => __('Tuto en cours'),
            'metrics' => [
                [
                    'label' => __('Live Coding N1'),
                    'value' => $lcLabel,
                    'tone' => $lcTone,
                ],
                [
                    'label' => __('Attente LC N2'),
                    'value' => (string) $n2Count,
                    'tone' => $n2Count > 0 ? 'warning' : 'muted',
                ],
                [
                    'label' => __('Attente Présentation'),
                    'value' => (string) $presCount,
                    'tone' => $presCount > 0 ? 'info' : 'muted',
                ],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'tacheAffectations.index'),
        ];
    }
}
