<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\Providers\GatingRechercheStatsProvider;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class GatingRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-101';
    }

    public function defaultName(): string
    {
        return 'Validation Prototype (1er essai)';
    }

    public function defaultLabel(): string
    {
        return 'Taux de réussite dès la 1re soutenance Prototype';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure la part des apprenants évalués qui valident leur Prototype dès le premier essai (incluant les validations intermédiaires), sans passer par un rattrapage. Les données nominatives sont masquées lorsque le mode anonymisé est actif.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '(Apprenants validés au 1er essai / Apprenants évalués sur le Prototype) × 100';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-shield-alt';
    }

    public function defaultOrder(): int
    {
        return 101;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.gating';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $resolvedScope = $this->resolveDataScope($user);
        $statScope = StatScope::fromDashboardContext($user, $resolvedScope, $context);
        $metricResult = app(StatEngine::class)->resolve(GatingRechercheStatsProvider::KEY, $statScope);

        $res = $metricResult->payload;
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $taux = (float) ($d['taux_gating_global'] ?? 0);
        $seuilExcellence = (float) ($d['seuil_excellence'] ?? 80);
        $seuilVigilance = (float) ($d['seuil_vigilance'] ?? 65);
        $couverture = (float) ($d['taux_couverture_evaluation'] ?? 0);

        if ($taux >= $seuilExcellence) {
            $highlight = __('Excellence');
            $highlightTone = 'success';
        } elseif ($taux >= $seuilVigilance) {
            $highlight = __('Vigilance');
            $highlightTone = 'warning';
        } else {
            $highlight = __('Alerte');
            $highlightTone = 'danger';
        }

        $note = __(':valides / :total évalués (:couv %)', [
            'valides' => $d['valides_premier_essai'],
            'total' => $d['total_evalues'],
            'couv' => $couverture,
        ]);

        $enRattrapage = (int) ($d['en_rattrapage'] ?? 0);
        $nonValides = (int) ($d['non_valides'] ?? 0);
        if ($enRattrapage > 0) {
            $note .= ' · ' . __(':n en rattrapage', ['n' => $enRattrapage]);
        }
        if ($nonValides > 0) {
            $note .= ' · ' . __(':n non validé(s)', ['n' => $nonValides]);
        }

        $highlightTitle = __('Seuils cibles de réussite au 1er essai : Excellence (>= :exc %), Vigilance (:vig % - :exc %), Alerte (< :vig %).', [
            'exc' => $seuilExcellence,
            'vig' => $seuilVigilance,
        ]);
        if ($couverture < 30.0) {
            $highlightTitle .= ' ' . __('Attention : couverture d’évaluation faible (:couv % des apprenants évalués).', ['couv' => $couverture]);
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['taux_gating_global_formate'],
                'highlight' => $highlight,
                'highlight_tone' => $highlightTone,
                'highlight_title' => $highlightTitle,
                'note' => $note,
                'sample_size' => $d['sample_size'],
                'computed_at_label' => $metricResult->computedAt->format('d/m/Y H:i'),
                'regime' => $metricResult->regime->value,
            ],
        ];
    }
}
