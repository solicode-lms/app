<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgTableauBord\Services\SuiviAccompagnementService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class InterventionRemediationRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-105';
    }

    public function defaultName(): string
    {
        return 'Autonomie et remédiations';
    }

    public function defaultLabel(): string
    {
        return 'Part d\'apprenants autonomes et suivi des remédiations';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Indique la part d\'apprenants autonomes sans intervention de remédiation et le taux de clôture des accompagnements engagés.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Autonomie = (Effectif - Apprenants avec remédiation) / Effectif × 100';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-bolt';
    }

    public function defaultOrder(): int
    {
        return 105;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.intervention';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(SuiviAccompagnementService::class)->getWidgetInterventionKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $resRate = $d['taux_resolution'];
        $seuilExc = (float) ($d['seuil_excellence'] ?? 85.0);

        if ($resRate === null) {
            $tone = 'success';
            $highlight = __('Aucune remédiation');
        } elseif ((float) $resRate >= $seuilExc) {
            $tone = 'success';
            $highlight = __('Clôturées : :res', ['res' => $d['taux_resolution_formate']]);
        } elseif ((float) $resRate >= 65.0) {
            $tone = 'warning';
            $highlight = __('Clôturées : :res', ['res' => $d['taux_resolution_formate']]);
        } else {
            $tone = 'danger';
            $highlight = __('Clôturées : :res', ['res' => $d['taux_resolution_formate']]);
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['taux_intervention_formate'],
                'highlight' => $highlight,
                'highlight_tone' => $tone,
                'highlight_title' => __('La valeur principale mesure l\'autonomie sans remédiation. Objectif de clôture des remédiations engagées : >= :exc %.', [
                    'exc' => $seuilExc,
                ]),
                'note' => __(':rem accompagné(s) · :blo en cours sur :tot', [
                    'rem' => $d['total_remedies'],
                    'blo' => $d['total_bloques'],
                    'tot' => $d['total_apprenants'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
