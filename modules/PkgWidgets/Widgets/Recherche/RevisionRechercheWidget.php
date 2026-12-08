<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class RevisionRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-102';
    }

    public function defaultName(): string
    {
        return 'IND-102 — Fréquence des révisions';
    }

    public function defaultLabel(): string
    {
        return 'Boucles de correction par tâche réalisée';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure le nombre moyen de retours en révision par tâche ainsi que le taux de réussite directe au premier jet.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Total révisions / Total tâches réalisées';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-redo-alt';
    }

    public function defaultOrder(): int
    {
        return 102;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.revisions';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(RealisationTacheService::class)->getWidgetRevisionKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['frequence_globale'] . ' itér.',
                'highlight' => __('1er jet : :tx', ['tx' => $d['taux_premier_jet_formate']]),
                'note' => __(':rev révisions sur :taches tâches', [
                    'rev' => $d['total_revisions'],
                    'taches' => $d['total_taches'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
