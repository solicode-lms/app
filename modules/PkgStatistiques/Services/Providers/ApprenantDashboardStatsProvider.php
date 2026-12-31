<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.apprenant.synthese` (Régime JIT — temps réel individuel pour les 4 KPI Apprenant).
 */
class ApprenantDashboardStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.apprenant.synthese';

    public function key(): string
    {
        return self::KEY;
    }

    public function regime(): StatRegimeEnum
    {
        return StatRegimeEnum::JIT;
    }

    public function ttlSeconds(): int
    {
        return 0;
    }

    public function domains(): array
    {
        return ['taches', 'presences', 'live_coding'];
    }

    public function compute(StatScope $scope): array
    {
        $apprenantId = $scope->apprenantId;
        if (!$apprenantId) {
            return ['summary' => []];
        }

        $today = $scope->dateReference ?: Carbon::today()->toDateString();

        // 1. Présence du jour
        $presenceCode = 'NON_CONVOQUE';
        $presenceLabel = __('Aucune séance');
        if (Schema::hasTable('presences') && Schema::hasTable('seance_formations')) {
            $pRow = DB::table('presences as pr')
                ->join('seance_formations as sf', 'sf.id', '=', 'pr.seance_formation_id')
                ->where('pr.apprenant_id', $apprenantId)
                ->whereDate('sf.date_seance', $today)
                ->orderByDesc('pr.id')
                ->select(['pr.est_present', 'pr.confirme_apprenant_at'])
                ->first();

            if ($pRow) {
                if ($pRow->est_present === 1 || $pRow->est_present === true) {
                    $presenceCode = 'PRESENT';
                    $presenceLabel = __('Présent');
                } elseif ($pRow->est_present === 0 || $pRow->est_present === false) {
                    $presenceCode = 'ABSENT';
                    $presenceLabel = __('Absent');
                } elseif (!empty($pRow->confirme_apprenant_at)) {
                    $presenceCode = 'A_VERIFIER';
                    $presenceLabel = __('À vérifier');
                } else {
                    $presenceCode = 'EN_ATTENTE';
                    $presenceLabel = __('En attente');
                }
            }
        }

        // 2. Tâches de l'apprenant (filtrées par projet actif si présent)
        $inProgress = 0;
        $regularInProgress = 0;
        $besoinAide = 0;
        $revision = 0;
        $validees = 0;
        $restantes = 0;
        $totalTaches = 0;
        $isPresenterN1 = false;
        $pendingLcN2 = 0;
        $pendingPres = 0;

        $rtQuery = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->leftJoin('taches as t', 't.id', '=', 'rt.tache_id')
            ->leftJoin('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
            ->leftJoin('phase_projets as pp', 'pp.id', '=', 't.phase_projet_id')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->where('rp.apprenant_id', $apprenantId);

        if (!empty($scope->projetIds)) {
            $rtQuery->whereIn('ap.projet_id', $scope->projetIds);
        }

        $rtRows = $rtQuery->select([
            'rt.is_live_coding',
            'rt.is_parallel_allowed',
            'wt.code as wf_code',
            'pe.code as pe_code',
            'pp.code as pp_code',
        ])->get();

        foreach ($rtRows as $row) {
            $totalTaches++;
            $code = (string) ($row->wf_code ?? 'TODO');
            if ($code === 'IN_PROGRESS') {
                $inProgress++;
                if (empty($row->is_parallel_allowed)) {
                    $regularInProgress++;
                }
            }
            if ($code === 'BESOIN_AIDE') {
                $besoinAide++;
            }
            if ($code === 'REVISION_NECESSAIRE') {
                $revision++;
            }
            if (in_array($code, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
                $validees++;
            } else {
                $restantes++;
            }
            if (in_array($code, ['IN_LIVE_CODING', 'READY_FOR_LIVE_CODING'], true) || !empty($row->is_live_coding)) {
                if (($row->pe_code ?? '') === 'N2' || ($row->pp_code ?? '') === 'PROTOTYPE') {
                    $pendingLcN2++;
                } else {
                    $isPresenterN1 = true;
                }
            }
            if (($row->pp_code ?? '') === 'PRESENTATION' && in_array($code, ['READY_FOR_LIVE_CODING', 'TO_APPROVE', 'EN_EVALUATION'], true)) {
                $pendingPres++;
            }
        }

        // 3. Projet actif
        $projetTitre = '—';
        $projetDeadline = null;
        $rpQuery = DB::table('realisation_projets as rp')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->join('projets as p', 'p.id', '=', 'ap.projet_id')
            ->where('rp.apprenant_id', $apprenantId);
        if (!empty($scope->projetIds)) {
            $rpQuery->whereIn('ap.projet_id', $scope->projetIds);
        }
        $rpRow = $rpQuery->orderByDesc('ap.id')
            ->select(['p.titre', 'ap.date_fin'])
            ->first();
        if ($rpRow) {
            $projetTitre = (string) ($rpRow->titre ?? '—');
            $projetDeadline = $rpRow->date_fin ? Carbon::parse($rpRow->date_fin)->format('d/m/Y') : null;
        }
        $projetPct = $totalTaches > 0 ? (int) round(($validees / $totalTaches) * 100) : 0;

        // 4. Moyenne compétences
        $compPct = null;
        if (Schema::hasTable('realisation_competences')) {
            $avg = DB::table('realisation_competences')
                ->where('apprenant_id', $apprenantId)
                ->avg('progression_cache');
            if ($avg !== null) {
                $compPct = (int) round((float) $avg);
            }
        }

        $isHorsCadre = $regularInProgress > 1 || ($inProgress === 0 && $presenceCode === 'PRESENT' && $restantes > 0);

        return [
            'summary' => [
                'presence_code' => $presenceCode,
                'presence_label' => $presenceLabel,
                'taches_en_cours_count' => $inProgress,
                'is_hors_cadre' => $isHorsCadre,
                'is_presenter_n1' => $isPresenterN1,
                'pending_lc_n2_count' => $pendingLcN2,
                'pending_presentation_count' => $pendingPres,
                'projet_titre' => $projetTitre,
                'projet_deadline' => $projetDeadline,
                'projet_progression_pct' => $projetPct,
                'taches_restantes_count' => $restantes,
                'taches_validees_count' => $validees,
                'besoin_aide_count' => $besoinAide,
                'revision_count' => $revision,
                'competences_pct' => $compPct,
            ],
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $s = $payload['summary'] ?? [];

        return ((int) ($s['besoin_aide_count'] ?? 0)) > 0
            || ((int) ($s['revision_count'] ?? 0)) > 0
            || !empty($s['is_presenter_n1']);
    }
}
