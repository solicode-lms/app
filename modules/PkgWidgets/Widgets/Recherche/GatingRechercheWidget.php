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
        return 'Validation Prototype (1er essai)';
    }

    public function defaultLabel(): string
    {
        return 'Taux de réussite dès la 1re soutenance Prototype';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure la part des apprenants évalués qui valident leur Prototype dès la première tentative, sans passer par une remédiation. Les données nominatives sont masquées lorsque le mode anonymisé est actif.';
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
        $res = app(RealisationProjetService::class)->getWidgetGatingKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $taux = (float) ($d['taux_gating_global'] ?? 0);
        $seuilExcellence = (float) ($d['seuil_excellence'] ?? 80);
        $seuilVigilance = (float) ($d['seuil_vigilance'] ?? 65);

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

        $note = __(':valides / :total validés au 1er essai', [
            'valides' => $d['valides_premier_essai'],
            'total' => $d['total_evalues'],
        ]);
        if (!empty($d['en_remediation'])) {
            $note .= ' · ' . __(':n en remédiation', ['n' => $d['en_remediation']]);
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['taux_gating_global_formate'],
                'highlight' => $highlight,
                'highlight_tone' => $highlightTone,
                'highlight_title' => __('Seuils cibles de réussite au 1er essai : Excellence (>= :exc %), Vigilance (:vig % - :exc %), Alerte (< :vig %).', [
                    'exc' => $seuilExcellence,
                    'vig' => $seuilVigilance,
                ]),
                'note' => $note,
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
