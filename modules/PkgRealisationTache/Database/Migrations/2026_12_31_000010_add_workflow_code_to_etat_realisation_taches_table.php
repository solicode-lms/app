<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('etat_realisation_taches')) {
            return;
        }

        if (!Schema::hasColumn('etat_realisation_taches', 'workflow_code')) {
            Schema::table('etat_realisation_taches', function (Blueprint $table) {
                $table->string('workflow_code', 40)
                    ->nullable()
                    ->after('workflow_tache_id')
                    ->index('etat_realisation_taches_workflow_code_idx');
            });
        }

        if (
            Schema::hasTable('workflow_taches')
            && Schema::hasColumn('etat_realisation_taches', 'workflow_tache_id')
        ) {
            $codesById = DB::table('workflow_taches')
                ->pluck('code', 'id')
                ->all();

            foreach ($codesById as $workflowId => $code) {
                if (!is_string($code) || trim($code) === '') {
                    continue;
                }

                DB::table('etat_realisation_taches')
                    ->where('workflow_tache_id', (int) $workflowId)
                    ->where(function ($q) {
                        $q->whereNull('workflow_code')
                            ->orWhere('workflow_code', '');
                    })
                    ->update(['workflow_code' => trim($code)]);
            }
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('etat_realisation_taches')
            && Schema::hasColumn('etat_realisation_taches', 'workflow_code')
        ) {
            Schema::table('etat_realisation_taches', function (Blueprint $table) {
                $table->dropIndex('etat_realisation_taches_workflow_code_idx');
                $table->dropColumn('workflow_code');
            });
        }
    }
};
