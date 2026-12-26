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
        return 'IND-105 — Intervention & Remédiation';
    }

    public function defaultLabel(): string
    {
        return 'Autonomie initiale et résolution des remédiations';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Suit la part d\'apprenants autonomes sans remédiation et le taux de résolution des interventions d\'étayage enregistrées.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Autonomie = (N_total - N_remédiés) / N_total × 100';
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

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['taux_intervention_formate'],
                'highlight' => __('Résolution : :res', ['res' => $d['taux_resolution_formate']]),
                'note' => __(':rem remédié(s), :blo en cours sur :tot apprenants', [
                    'rem' => $d['total_remedies'],
                    'blo' => $d['total_bloques'],
                    'tot' => $d['total_apprenants'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
