<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class CouvertureCompetencesRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-107';
    }

    public function defaultName(): string
    {
        return 'Couverture des compétences';
    }

    public function defaultLabel(): string
    {
        return 'Taux d\'acquisition des micro-compétences';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Évalue la couverture du programme en mesurant la part des micro-compétences acquises sur les groupes analysés.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Acquisitions validées / (Effectif × Micro-compétences suivies) × 100';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-graduation-cap';
    }

    public function defaultOrder(): int
    {
        return 107;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.couverture';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(RealisationMicroCompetenceService::class)->getWidgetCouvertureKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $taux = (float) ($d['taux_macro'] ?? 0);
        $cible = (float) ($d['seuil_cible'] ?? 90.0);
        $impasse = (float) ($d['seuil_impasse'] ?? 50.0);

        if ($taux >= $cible) {
            $tone = 'success';
            $statut = __('Cible atteinte');
        } elseif ($taux >= $impasse) {
            $tone = 'info';
            $statut = __('En progression');
        } else {
            $tone = 'warning';
            $statut = __('Sous le seuil');
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['taux_macro_formate'],
                'highlight' => __(':statut · :g groupe(s)', [
                    'statut' => $statut,
                    'g' => $d['nb_groupes'],
                ]),
                'highlight_tone' => $tone,
                'highlight_title' => __('Seuils de couverture : Cible (>= :cible %), En progression (:imp - :cible %), Sous le seuil (< :imp %).', [
                    'cible' => $cible,
                    'imp' => $impasse,
                ]),
                'note' => __(':val / :req acquisitions validées', [
                    'val' => $d['total_validations'],
                    'req' => $d['total_requis'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
