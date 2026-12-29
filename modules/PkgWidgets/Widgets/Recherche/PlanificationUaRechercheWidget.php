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
        return 'Planification des unités d\'apprentissage';
    }

    public function defaultLabel(): string
    {
        return 'Part des unités d\'apprentissage planifiées en session';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure la part des unités d\'apprentissage du programme intégrées dans au moins une session de formation.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '(Unités planifiées / Total unités du programme) × 100';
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
        $taux = (float) ($d['tcp_ua_macro'] ?? 0);
        $cible = (float) ($d['seuil_cible'] ?? 90.0);
        $impasse = (float) ($d['seuil_impasse'] ?? 50.0);

        if ($taux >= $cible) {
            $tone = 'success';
            $statut = __('Complète');
        } elseif ($taux >= $impasse) {
            $tone = 'info';
            $statut = __('Partielle');
        } else {
            $tone = 'warning';
            $statut = __('Incomplète');
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['tcp_ua_macro_formate'],
                'highlight' => __(':statut · :s session(s)', [
                    'statut' => $statut,
                    's' => $d['total_sessions'],
                ]),
                'highlight_tone' => $tone,
                'highlight_title' => __('Seuils de planification : Complète (>= :cible %), Partielle (:imp - :cible %), Incomplète (< :imp %).', [
                    'cible' => $cible,
                    'imp' => $impasse,
                ]),
                'note' => __(':cov / :att planifiées (:manq manquantes)', [
                    'cov' => $d['total_couvertes'],
                    'att' => $d['total_attendues'],
                    'manq' => $d['total_manquantes'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
