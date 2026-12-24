<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('remediations') && !Schema::hasTable('suivi_accompagnements')) {
            Schema::rename('remediations', 'suivi_accompagnements');
        }

        if (!Schema::hasTable('suivi_accompagnements')) {
            return;
        }

        Schema::table('suivi_accompagnements', function (Blueprint $table) {
            if (!Schema::hasColumn('suivi_accompagnements', 'est_traite')) {
                $table->boolean('est_traite')->default(false)->after('est_resolu');
            }
            if (!Schema::hasColumn('suivi_accompagnements', 'traite_le')) {
                $table->dateTime('traite_le')->nullable()->after('est_traite');
            }
            if (!Schema::hasColumn('suivi_accompagnements', 'constat_accompagnement')) {
                $table->text('constat_accompagnement')->nullable()->after('diagnostic');
            }
        });

        // Synchroniser les lignes existantes déjà résolues
        DB::table('suivi_accompagnements')
            ->where('est_resolu', 1)
            ->update([
                'est_traite' => 1,
                'traite_le' => DB::raw('COALESCE(traite_le, updated_at, NOW())'),
            ]);

        // Reprise des tâches actuellement en BESOIN_AIDE sans suivi ouvert
        if (Schema::hasTable('realisation_taches') && Schema::hasTable('etat_realisation_taches') && Schema::hasTable('workflow_taches')) {
            $tachesBesoinAide = DB::table('realisation_taches as rt')
                ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
                ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
                ->leftJoin('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->leftJoin('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
                ->leftJoin('projets as p', 'p.id', '=', 'ap.projet_id')
                ->whereIn('wt.code', ['BESOIN_AIDE', 'EN_REMEDIATION'])
                ->select([
                    'rt.id as rt_id',
                    'p.formateur_id as projet_formateur_id',
                    'ert.formateur_id as etat_formateur_id',
                ])
                ->get();

            $fallbackFormateurId = Schema::hasTable('formateurs') ? DB::table('formateurs')->value('id') : null;
            $now = now();

            foreach ($tachesBesoinAide as $row) {
                $hasOpenSuivi = DB::table('suivi_accompagnements')
                    ->where('realisation_tache_id', $row->rt_id)
                    ->where('est_traite', 0)
                    ->exists();

                if ($hasOpenSuivi) {
                    continue;
                }

                $formateurId = $row->projet_formateur_id ?? $row->etat_formateur_id ?? $fallbackFormateurId;
                if (!$formateurId) {
                    continue;
                }

                DB::table('suivi_accompagnements')->insert([
                    'realisation_tache_id' => $row->rt_id,
                    'formateur_id' => $formateurId,
                    'type_remediation' => 'INDIVIDUELLE',
                    'diagnostic' => "Accompagnement requis (reprise état Besoin d'aide)",
                    'constat_accompagnement' => null,
                    'est_resolu' => 0,
                    'est_traite' => 0,
                    'traite_le' => null,
                    'reference' => 'SUIVI_' . $row->rt_id . '_' . date('Ymd') . '_' . uniqid(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('suivi_accompagnements')) {
            return;
        }

        Schema::table('suivi_accompagnements', function (Blueprint $table) {
            $cols = [];
            foreach (['est_traite', 'traite_le', 'constat_accompagnement'] as $col) {
                if (Schema::hasColumn('suivi_accompagnements', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        if (!Schema::hasTable('remediations')) {
            Schema::rename('suivi_accompagnements', 'remediations');
        }
    }
};
