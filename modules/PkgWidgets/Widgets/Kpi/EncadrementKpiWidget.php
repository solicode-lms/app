<?php

namespace Modules\PkgWidgets\Widgets\Kpi;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\Providers\EncadrementStatsProvider;
use Modules\PkgWidgets\Widgets\AbstractStatKpiWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * KPI 2 Formateur — Encadrement (Tuto #ordre, état Live Coding N1, Live Coding N2, Attente Présentation).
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
        return 'Tutoriel en cours, Live Coding N1/N2 & Présentations';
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
        $tutoOrdre = $s['tuto_ordre'] ?? null;
        $tutoSlug = trim((string) ($s['tuto_slug'] ?? ''));
        $tutoTitre = trim((string) ($s['tuto_titre'] ?? ''));

        $displayMain = $tutoOrdre !== null
            ? __('Tuto #:n', ['n' => (int) $tutoOrdre])
            : ($tutoSlug !== '' || $tutoTitre !== '' ? __('Tuto actif') : '—');

        $subtitle = $tutoSlug !== '' ? $tutoSlug : ($tutoTitre !== '' ? $tutoTitre : __('Aucun tutoriel en cours'));
        $subtitleTitleParts = array_values(array_filter([
            $tutoOrdre !== null ? ('#' . (int) $tutoOrdre) : null,
            $tutoSlug !== '' ? $tutoSlug : null,
            ($tutoTitre !== '' && $tutoTitre !== $tutoSlug) ? $tutoTitre : null,
        ]));
        $subtitleTitle = implode(' · ', $subtitleTitleParts) ?: $subtitle;

        $lcRunning = !empty($s['lc_n1_running']);
        $lcReady = !empty($s['lc_n1_ready']);
        $lcPresenter = $s['lc_n1_presenter'] ?? null;
        $prog = $s['lc_n1_progression'] ?? null;
        $seuil = $s['lc_n1_seuil'] ?? null;

        $highlight = null;
        $highlightTone = 'neutral';
        $highlightTitle = null;

        if ($lcRunning) {
            $highlight = __('Live Coding N1');
            $highlightTone = 'brand';
            $highlightTitle = $lcPresenter
                ? __('Live Coding N1 en cours — Présentateur : :n', ['n' => $lcPresenter])
                : __('Live Coding N1 en cours');
        } elseif ($lcReady) {
            $highlight = __('Live Coding prêt');
            $highlightTone = 'warning';
            $highlightTitle = __('Seuil atteint : Live Coding N1 prêt à démarrer');
        } elseif ($prog !== null && $seuil !== null) {
            $highlight = round((float) $prog) . ' % / ' . (int) $seuil . ' %';
            $highlightTone = 'neutral';
            $highlightTitle = __('Progression avant Live Coding N1');
        }

        $n2Count = (int) ($s['pending_live_coding_n2_count'] ?? 0);
        $presCount = (int) ($s['pending_presentation_count'] ?? 0);

        return [
            'count' => $n2Count + $presCount,
            'display_value' => $displayMain,
            'highlight' => $highlight,
            'highlight_tone' => $highlightTone,
            'highlight_title' => $highlightTitle,
            'subtitle' => $subtitle,
            'subtitle_title' => $subtitleTitle,
            'subtitle_truncate' => true,
            'metrics' => [
                [
                    'label' => __('Live Coding N2'),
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
