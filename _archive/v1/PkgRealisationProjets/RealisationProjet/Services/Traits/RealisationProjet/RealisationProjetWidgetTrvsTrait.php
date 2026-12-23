<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Illuminate\Support\Facades\DB;

trait RealisationProjetWidgetTrvsTrait
{
    /**
     * Calcule le KPI IND-106 (TRVS) sans aucun fallback fictif (ni 71.4%, ni 62.5%, ni 80%).
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetTrvsKpi(array $scope = []): array
    {
        $affectations = $this->buildWidgetAffectationsQuery($scope, false)
            ->with(['groupe', 'projet'])
            ->orderBy('date_debut', 'asc')
            ->get();

        if ($affectations->isEmpty()) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation de sprint trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $totalAttendues = 0;
        $totalValidees = 0;
        $avantAttendues = 0;
        $avantValidees = 0;
        $apresAttendues = 0;
        $apresValidees = 0;
        $sprints = [];

        foreach ($affectations as $idx => $aff) {
            $totalRp = DB::table('realisation_projets')->where('affectation_projet_id', $aff->id)->count();
            if ($totalRp === 0) {
                continue;
            }

            $validesRp = DB::table('realisation_projets as rp')
                ->join('etats_realisation_projets as erp', 'erp.id', '=', 'rp.etats_realisation_projet_id')
                ->where('rp.affectation_projet_id', $aff->id)
                ->where('erp.code', 'DONE')
                ->count();

            $hasLiveCoding = DB::table('realisation_projets as rp')
                ->join('realisation_taches as rt', 'rt.realisation_projet_id', '=', 'rp.id')
                ->where('rp.affectation_projet_id', $aff->id)
                ->where('rt.is_live_coding', 1)
                ->exists();

            if (!$hasLiveCoding) {
                $hasLiveCoding = DB::table('taches as t')
                    ->join('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
                    ->where('t.projet_id', $aff->projet_id)
                    ->where('pe.code', 'N2')
                    ->exists();
            }

            $totalAttendues += $totalRp;
            $totalValidees += $validesRp;

            if ($hasLiveCoding) {
                $apresAttendues += $totalRp;
                $apresValidees += $validesRp;
            } else {
                $avantAttendues += $totalRp;
                $avantValidees += $validesRp;
            }

            $trvs = round(($validesRp / $totalRp) * 100, 1);
            $sprints[] = [
                'index' => $idx + 1,
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe->code ?? 'Groupe',
                'projet_titre' => $aff->projet->titre ?? 'Sprint',
                'date_debut' => $aff->date_debut ? date('d/m/Y', strtotime((string) $aff->date_debut)) : '-',
                'has_live_coding' => $hasLiveCoding,
                'periode' => $hasLiveCoding ? 'Après Live Coding' : 'Avant Live Coding',
                'n_attendues' => $totalRp,
                'n_validees' => $validesRp,
                'trvs' => $trvs,
                'trvs_formate' => "{$trvs}%",
            ];
        }

        if ($totalAttendues === 0) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune réalisation de sprint enregistrée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $trvsGlobal = round(($totalValidees / $totalAttendues) * 100, 1);
        $trvsAvant = $avantAttendues > 0 ? round(($avantValidees / $avantAttendues) * 100, 1) : null;
        $trvsApres = $apresAttendues > 0 ? round(($apresValidees / $apresAttendues) * 100, 1) : null;
        $delta = ($trvsAvant !== null && $trvsApres !== null) ? round($trvsApres - $trvsAvant, 1) : null;

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'trvs_global' => $trvsGlobal,
                'trvs_global_formate' => "{$trvsGlobal}%",
                'total_attendues' => $totalAttendues,
                'total_validees' => $totalValidees,
                'trvs_avant_lc' => $trvsAvant,
                'trvs_apres_lc' => $trvsApres,
                'delta_trvs' => $delta,
                'delta_trvs_formate' => $delta !== null ? (($delta >= 0 ? '+' : '') . "{$delta} pts") : '--',
                'sprints_evolution' => $sprints,
                'sample_size' => $totalAttendues,
            ],
        ];
    }

    /**
     * Analyse détaillée IND-106 (anonymisable pour le rôle chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetTrvsDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $kpi = $this->getWidgetTrvsKpi($filters);
        $data = $kpi['data'] ?? [];
        $affectations = $this->buildWidgetAffectationsQuery($filters, false)
            ->with(['groupe', 'projet', 'realisationProjets.apprenant', 'realisationProjets.etatsRealisationProjet'])
            ->latest('date_debut')
            ->get();

        $apprenants = [];
        foreach ($affectations as $aff) {
            foreach ($aff->realisationProjets as $idx => $rp) {
                $appr = $rp->apprenant;
                $etatCode = $rp->etatsRealisationProjet?->code ?? 'TODO';
                $apprenants[] = [
                    'nom_complet' => $isAnonymized
                        ? ('Apprenant #' . ($idx + 1))
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? 'Apprenant')),
                    'groupe_code' => $aff->groupe?->code ?? 'Groupe',
                    'projet_titre' => $aff->projet?->titre ?? 'Sprint',
                    'etat_code' => $etatCode,
                    'est_valide' => $etatCode === 'DONE',
                    'note' => $rp->note_cache,
                ];
            }
        }

        return [
            'etat_donnee' => $kpi['etat'],
            'message_etat' => $kpi['message_etat'],
            'trvs_global' => $data['trvs_global'] ?? null,
            'trvs_global_formate' => $data['trvs_global_formate'] ?? '--',
            'total_attendues' => $data['total_attendues'] ?? 0,
            'total_validees' => $data['total_validees'] ?? 0,
            'trvs_avant_lc' => $data['trvs_avant_lc'] ?? null,
            'trvs_apres_lc' => $data['trvs_apres_lc'] ?? null,
            'delta_trvs_formate' => $data['delta_trvs_formate'] ?? '--',
            'sprints_evolution' => $data['sprints_evolution'] ?? [],
            'apprenants' => $apprenants,
        ];
    }
}
