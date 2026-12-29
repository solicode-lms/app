<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class AmorcageBenchmarkCohortesWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-100C';
    }

    public function defaultName(): string
    {
        return 'Amorçage par cohorte';
    }

    public function defaultLabel(): string
    {
        return 'Comparatif des délais d\'amorçage par groupe et session';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Compare le taux d\'amorçage et le délai moyen entre les cohortes (Groupes) et sessions (Projets), avec contrôle du délai cible et des absences sur la feuille de présence. Le mode anonymisé masque les formateurs.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Moyenne(date_1ere_soumission - date_lancement) regroupée par AffectationProjet';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultIcon(): string
    {
        return 'fas fa-layer-group';
    }

    public function defaultOrder(): int
    {
        return 110;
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

        $sessions = $detail['benchmark_sessions'] ?? [];
        if (empty($sessions)) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune session d\'affectation trouvée sur ce périmètre.'),
                'payload' => [],
            ];
        }

        usort($sessions, static function (array $a, array $b): int {
            $ma = $a['delai_moyen_minutes'] ?? PHP_INT_MAX;
            $mb = $b['delai_moyen_minutes'] ?? PHP_INT_MAX;

            return $ma <=> $mb;
        });

        $targetLabel = (string) ($detail['seuil_optimal_formate'] ?? '3h');
        $targetDefinition = __('Délai cible recommandé : maximum :cible entre le lancement de la session et la 1re tâche soumise.', ['cible' => $targetLabel]);

        $rows = [];
        $rowClasses = [];
        $rowFilters = [];
        $inSlaCount = 0;
        $outSlaCount = 0;

        foreach ($sessions as $idx => $session) {
            $dansSla = $session['dans_sla'] ?? null;
            $tags = [];
            if ($dansSla === true) {
                $inSlaCount++;
                $tags[] = 'in_sla';
                $delaiBg = '#28a745';
                $rowClasses[$idx] = '';
            } elseif ($dansSla === false) {
                $outSlaCount++;
                $tags[] = 'out_sla';
                $delaiBg = '#fd7e14';
                $rowClasses[$idx] = 'aui-table-row-warning';
            } else {
                $delaiBg = '#6c757d';
                $rowClasses[$idx] = '';
            }

            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $session['groupe_code'],
                    'subtitle' => $session['projet_titre'],
                ],
                [
                    'type' => 'badge',
                    'value' => "{$session['nb_amorces']} / {$session['total_apprenants']} ({$session['taux_presence']}%)",
                    'bg' => '#17a2b8',
                ],
                [
                    'type' => 'badge',
                    'value' => $session['delai_moyen_formate'],
                    'bg' => $delaiBg,
                    'title' => $targetDefinition,
                ],
            ];
            $rowFilters[$idx] = $tags;
        }

        return [
            'etat' => ($detail['etat_donnee'] ?? '') === 'NON_CALCULABLE' ? 'DONNEE_INCOMPLETE' : 'DISPONIBLE',
            'message_etat' => ($detail['etat_donnee'] ?? '') === 'NON_CALCULABLE'
                ? __('Délai moyen en attente de 1re soumission sur les sessions affichées.')
                : '',
            'payload' => [
                'count' => count($sessions),
                'indicators' => [
                    ['label' => __('Sessions'), 'value' => count($sessions), 'bg' => '#e9ecef', 'filter_key' => 'all'],
                    ['label' => __('Dans les temps'), 'value' => $inSlaCount, 'bg' => '#28a745', 'filter_key' => 'in_sla'],
                    ['label' => __('Hors délai'), 'value' => $outSlaCount, 'bg' => $outSlaCount > 0 ? '#fd7e14' : '#6c757d', 'filter_key' => 'out_sla'],
                ],
                'columns' => [
                    __('Cohorte / Session'),
                    __('Amorcés'),
                    __('Délai moyen'),
                ],
                'rows' => $rows,
                'row_classes' => $rowClasses,
                'row_filters' => $rowFilters,
            ],
        ];
    }
}
