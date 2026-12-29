<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Illuminate\Support\Facades\DB;

trait RealisationProjetWidgetTrvsTrait
{
    /**
     * Calcule le KPI IND-106 (Validation des sprints) en requêtes groupées sans fallback fictif.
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

        $affIds = $affectations->pluck('id')->all();
        $projetIds = $affectations->pluck('projet_id')->filter()->unique()->values()->all();

        $totalByAff = DB::table('realisation_projets')
            ->whereIn('affectation_projet_id', $affIds)
            ->selectRaw('affectation_projet_id, COUNT(*) as nb')
            ->groupBy('affectation_projet_id')
            ->pluck('nb', 'affectation_projet_id')
            ->all();

        $validesByAff = DB::table('realisation_projets as rp')
            ->join('etats_realisation_projets as erp', 'erp.id', '=', 'rp.etats_realisation_projet_id')
            ->whereIn('rp.affectation_projet_id', $affIds)
            ->where('erp.code', 'DONE')
            ->selectRaw('rp.affectation_projet_id, COUNT(*) as nb')
            ->groupBy('rp.affectation_projet_id')
            ->pluck('nb', 'rp.affectation_projet_id')
            ->all();

        $lcAffSet = DB::table('realisation_projets as rp')
            ->join('realisation_taches as rt', 'rt.realisation_projet_id', '=', 'rp.id')
            ->whereIn('rp.affectation_projet_id', $affIds)
            ->where('rt.is_live_coding', 1)
            ->distinct()
            ->pluck('rp.affectation_projet_id')
            ->flip()
            ->all();

        $n2ProjetSet = !empty($projetIds)
            ? DB::table('taches as t')
                ->join('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
                ->whereIn('t.projet_id', $projetIds)
                ->where('pe.code', 'N2')
                ->distinct()
                ->pluck('t.projet_id')
                ->flip()
                ->all()
            : [];

        $totalAttendues = 0;
        $totalValidees = 0;
        $avantAttendues = 0;
        $avantValidees = 0;
        $apresAttendues = 0;
        $apresValidees = 0;
        $sprints = [];

        foreach ($affectations as $idx => $aff) {
            $totalRp = (int) ($totalByAff[$aff->id] ?? 0);
            if ($totalRp === 0) {
                continue;
            }

            $validesRp = (int) ($validesByAff[$aff->id] ?? 0);
            $hasLiveCoding = isset($lcAffSet[$aff->id]) || isset($n2ProjetSet[$aff->projet_id]);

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
                'groupe_code' => $aff->groupe->code ?? __('Groupe'),
                'projet_titre' => $aff->projet->titre ?? __('Sprint'),
                'date_debut' => $aff->date_debut ? date('d/m/Y', strtotime((string) $aff->date_debut)) : '-',
                'has_live_coding' => $hasLiveCoding,
                'periode' => $hasLiveCoding ? __('Avec soutenance') : __('Sans soutenance'),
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
        $globalIndex = 0;

        foreach ($affectations as $aff) {
            foreach ($aff->realisationProjets as $rp) {
                $globalIndex++;
                $appr = $rp->apprenant;
                $etatCode = (string) ($rp->etatsRealisationProjet?->code ?? 'TODO');
                $etatLabel = match ($etatCode) {
                    'DONE' => __('Validé'),
                    'IN_PROGRESS' => __('En cours'),
                    'READY_FOR_LIVE_CODING' => __('Prêt pour évaluation'),
                    'TODO' => __('À faire'),
                    default => $rp->etatsRealisationProjet?->titre ?? ucfirst(strtolower(str_replace('_', ' ', $etatCode))),
                };
                $etatTone = match ($etatCode) {
                    'DONE' => 'success',
                    'IN_PROGRESS', 'READY_FOR_LIVE_CODING' => 'info',
                    default => 'neutral',
                };

                $apprenants[] = [
                    'nom_complet' => $isAnonymized
                        ? __('Apprenant #:num', ['num' => $globalIndex])
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? __('Apprenant'))),
                    'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                    'projet_titre' => $aff->projet?->titre ?? __('Sprint'),
                    'etat_code' => $etatCode,
                    'etat_label' => $etatLabel,
                    'etat_tone' => $etatTone,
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
            'delta_trvs' => $data['delta_trvs'] ?? null,
            'delta_trvs_formate' => $data['delta_trvs_formate'] ?? '--',
            'sprints_evolution' => $data['sprints_evolution'] ?? [],
            'apprenants' => $apprenants,
        ];
    }
}
