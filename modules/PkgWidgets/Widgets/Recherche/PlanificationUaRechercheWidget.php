<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgSessions\Services\AlignementUaService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class PlanificationUaRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-108';
    }

    public function defaultName(): string
    {
        return 'IND-108 — Planification UA (TCP-UA)';
    }

    public function defaultLabel(): string
    {
        return 'Couverture de planification des unités d\'apprentissage';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure la part des unités d\'apprentissage du programme effectivement alignées dans au moins une session de formation.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '(UAs alignées en sessions / Total UAs du référentiel filière) × 100';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-calendar-check';
    }

    public function defaultOrder(): int
    {
        return 108;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.tcp-ua';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(AlignementUaService::class)->getWidgetPlanificationUaKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['tcp_ua_macro_formate'],
                'highlight' => __(':s session(s)', ['s' => $d['total_sessions']]),
                'note' => __(':cov / :att UA planifiées (:manq manquantes)', [
                    'cov' => $d['total_couvertes'],
                    'att' => $d['total_attendues'],
                    'manq' => $d['total_manquantes'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
