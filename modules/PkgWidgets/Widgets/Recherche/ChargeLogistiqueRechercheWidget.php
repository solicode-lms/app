<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgTableauBord\Services\LogActiviteFormateurService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class ChargeLogistiqueRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-103';
    }

    public function defaultName(): string
    {
        return 'Charge de préparation et suivi';
    }

    public function defaultLabel(): string
    {
        return 'Temps estimé de préparation et suivi par session';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Estime le temps consacré par les formateurs à la préparation, au suivi, à la validation et aux retours par session. Les noms des formateurs sont masqués en mode anonymisé.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Moyenne(actes de préparation, suivi et validation × barème) par session';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-clipboard-check';
    }

    public function defaultOrder(): int
    {
        return 103;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.charge-logistique';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(LogActiviteFormateurService::class)->getWidgetChargeLogistiqueKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $heures = (float) ($d['charge_moyenne_heures'] ?? 0);
        $seuilOptimal = (float) ($d['seuil_optimal'] ?? 2.5);
        $plafond = (float) ($d['plafond_cible'] ?? 3.0);
        $seuilAlerte = (float) ($d['seuil_alerte'] ?? 5.0);

        if ($heures <= $seuilOptimal) {
            $tone = 'success';
            $statut = __('Maîtrisée');
        } elseif ($heures <= $plafond) {
            $tone = 'info';
            $statut = __('Dans la cible');
        } elseif ($heures <= $seuilAlerte) {
            $tone = 'warning';
            $statut = __('Vigilance');
        } else {
            $tone = 'danger';
            $statut = __('Surcharge');
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['charge_moyenne_formatee'],
                'highlight' => __(':statut · Cible <= :cible h', [
                    'statut' => $statut,
                    'cible' => $plafond,
                ]),
                'highlight_tone' => $tone,
                'highlight_title' => __('Charge moyenne estimée par session : Maîtrisée (<= :opt h), Cible (<= :plaf h), Alerte (> :al h).', [
                    'opt' => $seuilOptimal,
                    'plaf' => $plafond,
                    'al' => $seuilAlerte,
                ]),
                'note' => __(':nb formateur(s) · moyenne par session', ['nb' => $d['nombre_formateurs']]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
