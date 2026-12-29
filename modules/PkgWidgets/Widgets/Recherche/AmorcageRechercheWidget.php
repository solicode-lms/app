<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class AmorcageRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-100';
    }

    public function defaultName(): string
    {
        return 'IND-100 — Temps d\'amorçage';
    }

    public function defaultLabel(): string
    {
        return 'Délai moyen entre lancement et 1re soumission';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure le délai moyen entre le lancement officiel d\'une session et la première soumission de tâche des apprenants présents en séance (vérifié via PkgAbsences lorsque disponible). Les données affichées au rôle Chercheur sont agrégées et anonymisées.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Moyenne(date_1ere_soumission - date_lancement_officiel) des présents (PkgAbsences) en minutes';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-stopwatch';
    }

    public function defaultOrder(): int
    {
        return 100;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.amorcage';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(RealisationProjetService::class)->getWidgetAmorcageKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $slaLabel = $d['seuil_optimal_formate'] ?? '3h';

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['delai_moyen_formate'],
                'highlight' => $d['dans_sla'] ? __('Dans le SLA') : __('Hors SLA'),
                'highlight_tone' => $d['dans_sla'] ? 'success' : 'warning',
                'highlight_title' => __('SLA (Service Level Agreement) : objectif de délai maximal d\'amorçage fixé à :sla pour qu\'un apprenant présent démarre sa 1re tâche.', [
                    'sla' => $slaLabel,
                ]),
                'note' => __(':amorces / :total amorcés · Médiane : :med · SLA : :sla', [
                    'amorces' => $d['nb_amorces'],
                    'total' => $d['total_apprenants'],
                    'med' => $d['delai_median_formate'],
                    'sla' => $slaLabel,
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
