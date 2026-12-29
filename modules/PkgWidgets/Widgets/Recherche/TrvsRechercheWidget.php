<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class TrvsRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-106';
    }

    public function defaultName(): string
    {
        return 'Validation des sprints';
    }

    public function defaultLabel(): string
    {
        return 'Part des réalisations validées par sprint';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure la proportion de réalisations de projets validées sur les sprints, avec comparaison entre les sprints sans et avec soutenance Live Coding.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return '(Réalisations validées / Total réalisations attendues) × 100';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-chart-line';
    }

    public function defaultOrder(): int
    {
        return 106;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.trvs';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(RealisationProjetService::class)->getWidgetTrvsKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $delta = $d['delta_trvs'] ?? null;
        if ($delta === null) {
            $tone = ((float) ($d['trvs_global'] ?? 0)) >= 75.0 ? 'success' : 'info';
            $highlight = __('Comparaison indisponible');
        } elseif ((float) $delta >= 0) {
            $tone = 'success';
            $highlight = __('Écart soutenance : :delta', ['delta' => $d['delta_trvs_formate']]);
        } else {
            $tone = 'warning';
            $highlight = __('Écart soutenance : :delta', ['delta' => $d['delta_trvs_formate']]);
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['trvs_global_formate'],
                'highlight' => $highlight,
                'highlight_tone' => $tone,
                'highlight_title' => __('Compare le taux de validation entre les sprints avec soutenance Live Coding et ceux sans soutenance.'),
                'note' => __(':val / :att réalisations validées', [
                    'val' => $d['total_validees'],
                    'att' => $d['total_attendues'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
