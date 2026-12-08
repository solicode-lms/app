<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class TrvsRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-106';
    }

    public function defaultName(): string
    {
        return 'IND-106 — TRVS (Validation Sprint)';
    }

    public function defaultLabel(): string
    {
        return 'Taux de réalisation validée par sprint';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure la proportion de réalisations de projets validées (DONE) sur les sprints, en comparant avant et après Live Coding.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '(Réalisations DONE / Total réalisations attendues) × 100';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-chart-line';
    }

    public function defaultOrder(): int
    {
        return 106;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.trvs';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(RealisationProjetService::class)->getWidgetTrvsKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['trvs_global_formate'],
                'highlight' => __('Delta LC : :delta', ['delta' => $d['delta_trvs_formate']]),
                'note' => __(':val / :att réalisations validées', [
                    'val' => $d['total_validees'],
                    'att' => $d['total_attendues'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
