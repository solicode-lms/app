<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAG_AUTO_POST_LC = '[Auto post-Validation Live Coding]';
    private const TAG_DEMANDE_APPRENANT = '[Demande Apprenant]';
    private const AUTO_REPRISE_DIAGNOSTIC = "Accompagnement requis (reprise état Besoin d'aide)";
    private const CORRECTION_MESSAGE = "[Correction migration] Remise à l'état À faire (Auto post-Validation Live Coding sans Live Coding sur la tâche).";

    public function up(): void
    {
        if (
            !Schema::hasTable('realisation_taches')
            || !Schema::hasTable('etat_realisation_taches')
            || !Schema::hasTable('workflow_taches')
            || !Schema::hasTable('historique_realisation_taches')
        ) {
            return;
        }

        $hasTacheAffTable = Schema::hasTable('tache_affectations');
        $hasTaDateCol = $hasTacheAffTable && Schema::hasColumn('tache_affectations', 'date_fin_live_coding_collectif');
        $hasSuiviTable = Schema::hasTable('suivi_accompagnements');
        $hasRealisationProjets = Schema::hasTable('realisation_projets')
            && Schema::hasTable('affectation_projets')
            && Schema::hasTable('projets');

        $query = DB::table('realisation_taches as rt')
            ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->whereIn('wt.code', ['BESOIN_AIDE', 'EN_REMEDIATION'])
            ->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('historique_realisation_taches as h_auto')
                    ->whereColumn('h_auto.realisation_tache_id', 'rt.id')
                    ->where('h_auto.changement', 'like', '%' . self::TAG_AUTO_POST_LC . '%');
            })
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('historique_realisation_taches as h_dem')
                    ->whereColumn('h_dem.realisation_tache_id', 'rt.id')
                    ->where('h_dem.changement', 'like', '%' . self::TAG_DEMANDE_APPRENANT . '%');
            });

        if ($hasTaDateCol) {
            $query->leftJoin('tache_affectations as ta', 'ta.id', '=', 'rt.tache_affectation_id')
                ->whereNull('ta.date_fin_live_coding_collectif');
        }

        $selects = [
            'rt.id as rt_id',
            'ert.formateur_id as etat_formateur_id',
        ];

        if ($hasRealisationProjets) {
            $query->leftJoin('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->leftJoin('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
                ->leftJoin('projets as p', 'p.id', '=', 'ap.projet_id');
            $selects[] = 'p.formateur_id as projet_formateur_id';
        } else {
            $selects[] = DB::raw('NULL as projet_formateur_id');
        }

        $candidates = $query->select($selects)->get();
        if ($candidates->isEmpty()) {
            return;
        }

        $todoByFormateur = DB::table('etat_realisation_taches as ert')
            ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->where('wt.code', 'TODO')
            ->select(['ert.id', 'ert.formateur_id'])
            ->orderBy('ert.id')
            ->get();

        $globalTodoId = $todoByFormateur->first()?->id;
        if (!$globalTodoId) {
            return;
        }

        $todoMap = [];
        foreach ($todoByFormateur as $todoRow) {
            if ($todoRow->formateur_id !== null && !isset($todoMap[$todoRow->formateur_id])) {
                $todoMap[$todoRow->formateur_id] = (int) $todoRow->id;
            }
        }

        $now = now();
        $hasHistoryRef = Schema::hasColumn('historique_realisation_taches', 'reference');
        $hasHistoryTimestamps = Schema::hasColumn('historique_realisation_taches', 'created_at')
            && Schema::hasColumn('historique_realisation_taches', 'updated_at');
        $hasRtUpdatedAt = Schema::hasColumn('realisation_taches', 'updated_at');

        DB::transaction(function () use (
            $candidates,
            $todoMap,
            $globalTodoId,
            $hasSuiviTable,
            $hasHistoryRef,
            $hasHistoryTimestamps,
            $hasRtUpdatedAt,
            $now
        ) {
            foreach ($candidates as $row) {
                $formateurId = $row->projet_formateur_id ?? $row->etat_formateur_id;
                $targetTodoId = ($formateurId !== null && isset($todoMap[$formateurId]))
                    ? $todoMap[$formateurId]
                    : (int) $globalTodoId;

                $rtUpdate = ['etat_realisation_tache_id' => $targetTodoId];
                if ($hasRtUpdatedAt) {
                    $rtUpdate['updated_at'] = $now;
                }

                DB::table('realisation_taches')
                    ->where('id', $row->rt_id)
                    ->update($rtUpdate);

                if ($hasSuiviTable) {
                    DB::table('suivi_accompagnements')
                        ->where('realisation_tache_id', $row->rt_id)
                        ->where('diagnostic', self::AUTO_REPRISE_DIAGNOSTIC)
                        ->whereNull('constat_accompagnement')
                        ->where('est_resolu', 0)
                        ->where('est_traite', 0)
                        ->delete();
                }

                $historyRow = [
                    'realisation_tache_id' => $row->rt_id,
                    'dateModification' => $now,
                    'changement' => self::CORRECTION_MESSAGE,
                    'user_id' => null,
                    'isFeedback' => 0,
                ];
                if ($hasHistoryRef) {
                    $historyRow['reference'] = 'CORR_AUTO_LC_' . $row->rt_id . '_' . date('Ymd') . '_' . uniqid();
                }
                if ($hasHistoryTimestamps) {
                    $historyRow['created_at'] = $now;
                    $historyRow['updated_at'] = $now;
                }

                DB::table('historique_realisation_taches')->insert($historyRow);
            }
        });
    }

    public function down(): void
    {
        // Migration corrective de données : aucun rollback automatique pour ne pas réintroduire de faux états Besoin d'aide.
    }
};
