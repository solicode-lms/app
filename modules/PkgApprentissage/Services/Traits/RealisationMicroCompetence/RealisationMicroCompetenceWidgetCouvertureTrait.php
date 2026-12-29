<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationMicroCompetence;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationMicroCompetenceWidgetCouvertureTrait
{
    /**
     * Calcule le KPI IND-107 (Couverture des compétences) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetCouvertureKpi(array $scope = []): array
    {
        $detail = $this->getWidgetCouvertureDetail($scope, true);
        if (($detail['etat_donnee'] ?? '') !== 'DISPONIBLE') {
            return [
                'etat' => $detail['etat_donnee'] ?? 'AUCUN_ENREGISTREMENT',
                'message_etat' => $detail['message_etat'] ?? __('Aucune réalisation de micro-compétence trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'taux_macro' => $detail['taux_macro'],
                'taux_macro_formate' => $detail['taux_macro_formate'],
                'total_validations' => $detail['total_validations'],
                'total_requis' => $detail['total_requis'],
                'seuil_cible' => $detail['seuil_cible'],
                'seuil_impasse' => $detail['seuil_impasse'],
                'nb_groupes' => count($detail['groupes_benchmark']),
                'sample_size' => $detail['total_requis'],
            ],
        ];
    }

    /**
     * Analyse détaillée IND-107 (préchargée sans N+1, couverture référentiel par groupe et micro-compétence).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetCouvertureDetail(array $filters = [], bool $isAnonymized = false): array
    {
        if (!Schema::hasTable('realisation_micro_competences')) {
            return [
                'etat_donnee' => 'NON_CALCULABLE',
                'message_etat' => __('Table des réalisations de micro-compétences absente.'),
                'groupes_benchmark' => [],
                'matrice_micro_competences' => [],
            ];
        }

        $groupesQuery = Groupe::query()->with(['filiere', 'apprenants:id']);
        if (!empty($filters['groupe_id'])) {
            $groupesQuery->where('id', (int) $filters['groupe_id']);
        } elseif (!empty($filters['groupe_ids'])) {
            $groupesQuery->whereIn('id', array_map('intval', $filters['groupe_ids']));
        } elseif (!empty($filters['projet_id'])) {
            $gIds = AffectationProjet::where('projet_id', (int) $filters['projet_id'])->pluck('groupe_id')->all();
            $groupesQuery->whereIn('id', !empty($gIds) ? $gIds : [-1]);
        } elseif (!empty($filters['projet_ids'])) {
            $gIds = AffectationProjet::whereIn('projet_id', array_map('intval', $filters['projet_ids']))->pluck('groupe_id')->all();
            $groupesQuery->whereIn('id', !empty($gIds) ? $gIds : [-1]);
        } elseif (!empty($filters['filiere_id'])) {
            $groupesQuery->where('filiere_id', (int) $filters['filiere_id']);
        } else {
            $groupesQuery->has('apprenants');
        }

        $groupes = $groupesQuery->orderBy('code')->get();
        if ($groupes->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucun groupe avec apprenants trouvé sur ce périmètre.'),
                'groupes_benchmark' => [],
                'matrice_micro_competences' => [],
            ];
        }

        $etatDoneId = (int) DB::table('etat_realisation_micro_competences')->where('code', 'DONE')->value('id');
        if ($etatDoneId <= 0) {
            return [
                'etat_donnee' => 'NON_CALCULABLE',
                'message_etat' => __('État de validation introuvable pour les micro-compétences.'),
                'groupes_benchmark' => [],
                'matrice_micro_competences' => [],
            ];
        }

        $allApprenantsIds = $groupes->flatMap(static fn ($g) => $g->apprenants->pluck('id'))->unique()->values()->all();
        if (empty($allApprenantsIds)) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucun apprenant inscrit dans les groupes filtrés.'),
                'groupes_benchmark' => [],
                'matrice_micro_competences' => [],
            ];
        }

        $rmcStats = DB::table('realisation_micro_competences')
            ->whereIn('apprenant_id', $allApprenantsIds)
            ->select([
                'apprenant_id',
                'micro_competence_id',
                DB::raw("CASE WHEN etat_realisation_micro_competence_id = {$etatDoneId} THEN 1 ELSE 0 END as is_done"),
            ])
            ->get()
            ->groupBy('apprenant_id');

        $benchmark = [];
        $totalValidations = 0;
        $totalRequis = 0;

        foreach ($groupes as $g) {
            $apprenantsIds = $g->apprenants->pluck('id')->all();
            $effectif = count($apprenantsIds);
            if ($effectif === 0) {
                continue;
            }

            $distinctMcIds = [];
            $validations = 0;
            foreach ($apprenantsIds as $aId) {
                foreach ($rmcStats->get($aId, collect()) as $row) {
                    $distinctMcIds[(int) $row->micro_competence_id] = true;
                    $validations += (int) $row->is_done;
                }
            }

            $totalMc = count($distinctMcIds);
            if ($totalMc === 0) {
                continue;
            }

            $requis = $effectif * $totalMc;
            $icp = round(($validations / $requis) * 100, 1);

            $totalValidations += $validations;
            $totalRequis += $requis;

            $benchmark[] = [
                'groupe_id' => $g->id,
                'groupe_code' => $g->code ?? $g->nom,
                'filiere_nom' => $g->filiere?->nom ?? '-',
                'effectif' => $effectif,
                'total_mc' => $totalMc,
                'validations' => $validations,
                'requis' => $requis,
                'icp' => $icp,
                'icp_formate' => "{$icp}%",
            ];
        }

        if ($totalRequis === 0 || empty($benchmark)) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune micro-compétence suivie sur ce périmètre.'),
                'groupes_benchmark' => [],
                'matrice_micro_competences' => [],
            ];
        }

        $tauxMacro = round(($totalValidations / $totalRequis) * 100, 1);

        $mcRows = DB::table('realisation_micro_competences as rmc')
            ->join('micro_competences as mc', 'mc.id', '=', 'rmc.micro_competence_id')
            ->join('competences as c', 'c.id', '=', 'mc.competence_id')
            ->whereIn('rmc.apprenant_id', $allApprenantsIds)
            ->select([
                'mc.id',
                'mc.code',
                'mc.titre',
                'c.code as competence_code',
                DB::raw('COUNT(*) as total_inscrits'),
                DB::raw("SUM(CASE WHEN rmc.etat_realisation_micro_competence_id = {$etatDoneId} THEN 1 ELSE 0 END) as nb_valides"),
            ])
            ->groupBy('mc.id', 'mc.code', 'mc.titre', 'c.code')
            ->orderBy('c.code')
            ->orderBy('mc.code')
            ->get()
            ->map(static function ($row): array {
                $tx = $row->total_inscrits > 0 ? round(($row->nb_valides / $row->total_inscrits) * 100, 1) : 0.0;
                return [
                    'code' => $row->code ?? ('MC-' . $row->id),
                    'titre' => $row->titre,
                    'competence_code' => $row->competence_code,
                    'nb_valides' => (int) $row->nb_valides,
                    'total_inscrits' => (int) $row->total_inscrits,
                    'taux' => $tx,
                    'taux_formate' => "{$tx}%",
                ];
            })
            ->all();

        $param = app(ParametrePedagogiqueService::class);
        $projetId = $filters['projet_id'] ?? null;

        return [
            'etat_donnee' => 'DISPONIBLE',
            'taux_macro' => $tauxMacro,
            'taux_macro_formate' => "{$tauxMacro}%",
            'total_validations' => $totalValidations,
            'total_requis' => $totalRequis,
            'seuil_cible' => (float) $param->get('couverture_cible_nationale_pourcentage', 90.0, $projetId),
            'seuil_impasse' => (float) $param->get('couverture_seuil_impasse_pourcentage', 50.0, $projetId),
            'groupes_benchmark' => $benchmark,
            'matrice_micro_competences' => $mcRows,
            'is_anonymized' => $isAnonymized,
        ];
    }
}
