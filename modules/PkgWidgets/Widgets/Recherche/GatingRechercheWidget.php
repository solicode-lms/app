<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class GatingRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-101';
    }

    public function defaultName(): string
    {
        return 'IND-101 — Validation Gating N2';
    }

    public function defaultLabel(): string
    {
        return 'Taux de validation au 1er essai (Prototype N2)';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Pourcentage d\'apprenants validant l\'épreuve de Live Coding Niveau 2 dès la première tentative sans passer par une remédiation.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '(Validés 1er essai / Total apprenants évalués N2) × 100';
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
        $res = app(RealisationProjetService::class)->getWidgetGatingKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['taux_gating_global_formate'],
                'highlight' => $d['taux_gating_global'] >= $d['seuil_excellence'] ? __('Excellence') : __('Suivi actif'),
                'note' => __(':valides / :total validés au 1er essai', [
                    'valides' => $d['valides_premier_essai'],
                    'total' => $d['total_evalues'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
