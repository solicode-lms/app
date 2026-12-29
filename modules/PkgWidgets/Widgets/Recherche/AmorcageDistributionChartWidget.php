<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class AmorcageDistributionChartWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-100B';
    }

    public function defaultName(): string
    {
        return 'IND-100 — Tranches d\'amorçage';
    }

    public function defaultLabel(): string
    {
        return 'Répartition des apprenants par délai d\'amorçage';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Ventile de façon anonymisée les réalisations par tranche de démarrage (< 1h, <= SLA, > SLA, absent au lancement via PkgAbsences, non amorcé). Les noms des apprenants ne sont pas exposés au rôle Chercheur afin de préserver la neutralité scientifique.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Effectif tranche / Total apprenants du périmètre × 100';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::CHART;
    }

    public function defaultIcon(): string
    {
        return 'fas fa-chart-bar';
    }

    public function defaultOrder(): int
    {
        return 109;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.amorcage';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $detail = app(RealisationProjetService::class)->getWidgetAmorcageDetail(
            $this->scopeFromContext($context),
            $context->isAnonymized
        );

        $etat = (string) ($detail['etat_donnee'] ?? 'AUCUN_ENREGISTREMENT');
        $total = (int) ($detail['total_apprenants'] ?? 0);

        if ($etat === 'AUCUN_ENREGISTREMENT' || $total === 0) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune réalisation apprenant enregistrée sur ce périmètre.'),
                'payload' => [],
            ];
        }

        $tranches = $detail['tranches'] ?? [];
        $slaLabel = (string) ($detail['seuil_optimal_formate'] ?? '3h');
        $definitions = [
            ['key' => 'eclair', 'label' => __('Démarrage éclair (< 1h)')],
            ['key' => 'optimal', 'label' => __('Dans les temps (<= SLA :sla)', ['sla' => $slaLabel])],
            ['key' => 'tardif', 'label' => __('Démarrage tardif (> SLA :sla)', ['sla' => $slaLabel])],
            ['key' => 'absence', 'label' => __('Absent au lancement')],
            ['key' => 'critique', 'label' => __('Présent, non amorcé')],
        ];

        $items = [];
        foreach ($definitions as $def) {
            $count = (int) ($tranches[$def['key']] ?? 0);
            $pct = (int) round(($count / $total) * 100);
            $items[] = [
                'label' => $def['label'],
                'value' => $pct,
                'display' => "{$count} / {$total} ({$pct}%)",
            ];
        }

        return [
            'etat' => $etat === 'NON_CALCULABLE' ? 'DONNEE_INCOMPLETE' : 'DISPONIBLE',
            'message_etat' => $etat === 'NON_CALCULABLE'
                ? __('Aucune première soumission en séance enregistrée : répartition provisoire.')
                : '',
            'payload' => [
                'count' => $total,
                'items' => $items,
            ],
        ];
    }
}
