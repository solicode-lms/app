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
        return 'IND-107 — Couverture Compétences (ICP)';
    }

    public function defaultLabel(): string
    {
        return 'Taux de validation des micro-compétences';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Évalue la couverture réelle du référentiel en comptant les micro-compétences validées (DONE) sur les groupes du périmètre.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Validations micro-compétences DONE / (Effectif × Micro-compétences) × 100';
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

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['taux_macro_formate'],
                'highlight' => __(':g groupe(s)', ['g' => $d['nb_groupes']]),
                'note' => __(':val / :req validations DONE', [
                    'val' => $d['total_validations'],
                    'req' => $d['total_requis'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
