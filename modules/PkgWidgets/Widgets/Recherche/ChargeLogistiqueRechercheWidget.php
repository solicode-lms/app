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
        return 'IND-103 — Charge logistique formateur';
    }

    public function defaultLabel(): string
    {
        return 'Charge administrative moyenne par session';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Évalue le temps logistique formateur (conception, suivi, validation, feedbacks) par session sur le périmètre analysé.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Moyenne(actes_administratifs × barème_minutes) par formateur';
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

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['charge_moyenne_formatee'],
                'highlight' => __('Plafond cible : :cible h', ['cible' => $d['plafond_cible']]),
                'note' => __(':nb formateur(s) analysé(s)', ['nb' => $d['nombre_formateurs']]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
