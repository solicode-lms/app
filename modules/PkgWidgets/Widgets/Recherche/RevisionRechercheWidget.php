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
        return 'Fréquence des révisions';
    }

    public function defaultLabel(): string
    {
        return 'Nombre moyen de révisions par tâche';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure le nombre moyen de retours en correction par tâche réalisée et la part des tâches validées dès le premier essai.';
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
        $freq = (float) ($d['frequence_globale'] ?? 0);
        $seuilOptimal = (float) ($d['seuil_optimal'] ?? 0.5);
        $seuilAlerte = (float) ($d['seuil_alerte'] ?? 1.0);

        if ($freq <= $seuilOptimal) {
            $tone = 'success';
            $statut = __('Optimal');
        } elseif ($freq <= $seuilAlerte) {
            $tone = 'warning';
            $statut = __('Vigilance');
        } else {
            $tone = 'danger';
            $statut = __('Élevée');
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['frequence_globale_formatee'],
                'highlight' => __(':statut · 1er essai : :tx', [
                    'statut' => $statut,
                    'tx' => $d['taux_premier_jet_formate'],
                ]),
                'highlight_tone' => $tone,
                'highlight_title' => __('Seuils recommandés par tâche : Optimal (<= :opt), Vigilance (:opt - :al), Élevée (> :al).', [
                    'opt' => $seuilOptimal,
                    'al' => $seuilAlerte,
                ]),
                'note' => __(':rev révision(s) sur :taches tâche(s)', [
                    'rev' => $d['total_revisions'],
                    'taches' => $d['total_taches'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
