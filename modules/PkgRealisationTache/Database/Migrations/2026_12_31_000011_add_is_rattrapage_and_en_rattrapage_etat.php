<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('realisation_taches') && !Schema::hasColumn('realisation_taches', 'is_rattrapage')) {
            Schema::table('realisation_taches', function (Blueprint $table) {
                $table->boolean('is_rattrapage')
                    ->default(false)
                    ->after('is_live_coding')
                    ->index('realisation_taches_is_rattrapage_idx');
            });
        }

        $this->syncEnRattrapageWorkflowAndEtats();
        $this->backfillHistoricalRattrapages();
    }

    public function down(): void
    {
        if (Schema::hasTable('realisation_taches') && Schema::hasColumn('realisation_taches', 'is_rattrapage')) {
            Schema::table('realisation_taches', function (Blueprint $table) {
                $table->dropIndex('realisation_taches_is_rattrapage_idx');
                $table->dropColumn('is_rattrapage');
            });
        }
    }

    protected function syncEnRattrapageWorkflowAndEtats(): void
    {
        $enum = WorkflowTacheEnum::EN_RATTRAPAGE;
        $colorId = null;

        if (Schema::hasTable('sys_colors')) {
            $colorId = DB::table('sys_colors')
                ->where('reference', $enum->defaultColorReference())
                ->orWhere('name', 'like', '%orange%')
                ->value('id');
            if ($colorId === null) {
                $colorId = DB::table('sys_colors')->value('id');
            }
        }

        $workflowId = null;
        if (Schema::hasTable('workflow_taches')) {
            $existingWf = DB::table('workflow_taches')->where('code', $enum->value)->first();
            if ($existingWf) {
                $workflowId = (int) $existingWf->id;
            } else {
                $wfPayload = [
                    'code' => $enum->value,
                    'titre' => $enum->label(),
                    'description' => $enum->description(),
                    'ordre' => $enum->defaultOrdre(),
                    'sys_color_id' => $colorId,
                    'reference' => $enum->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('workflow_taches', 'is_editable_only_by_formateur')) {
                    $wfPayload['is_editable_only_by_formateur'] = $enum->isEditableOnlyByFormateur();
                }
                $workflowId = (int) DB::table('workflow_taches')->insertGetId($wfPayload);
            }
        }

        if (!Schema::hasTable('etat_realisation_taches') || !Schema::hasTable('formateurs')) {
            return;
        }

        $hasWorkflowCode = Schema::hasColumn('etat_realisation_taches', 'workflow_code');
        $hasIsEditableOnly = Schema::hasColumn('etat_realisation_taches', 'is_editable_only_by_formateur');
        $formateurIds = DB::table('formateurs')->pluck('id')->all();

        foreach ($formateurIds as $formateurId) {
            $existsQuery = DB::table('etat_realisation_taches')
                ->where('formateur_id', (int) $formateurId);

            if ($hasWorkflowCode && $workflowId !== null) {
                $existsQuery->where(function ($q) use ($enum, $workflowId) {
                    $q->where('workflow_code', $enum->value)
                        ->orWhere('workflow_tache_id', $workflowId);
                });
            } elseif ($hasWorkflowCode) {
                $existsQuery->where('workflow_code', $enum->value);
            } elseif ($workflowId !== null) {
                $existsQuery->where('workflow_tache_id', $workflowId);
            } else {
                $existsQuery->where('nom', $enum->label());
            }

            $existingEtat = $existsQuery->first();
            if ($existingEtat) {
                $update = ['updated_at' => now()];
                if ($hasWorkflowCode && empty($existingEtat->workflow_code)) {
                    $update['workflow_code'] = $enum->value;
                }
                if ($hasIsEditableOnly && !$existingEtat->is_editable_only_by_formateur) {
                    $update['is_editable_only_by_formateur'] = true;
                }
                if (count($update) > 1) {
                    DB::table('etat_realisation_taches')->where('id', $existingEtat->id)->update($update);
                }
                continue;
            }

            $etatPayload = [
                'nom' => $enum->label(),
                'description' => $enum->description(),
                'ordre' => $enum->defaultOrdre(),
                'formateur_id' => (int) $formateurId,
                'workflow_tache_id' => $workflowId,
                'sys_color_id' => $colorId,
                'reference' => 'ERT-' . (int) $formateurId . '-' . $enum->value,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if ($hasWorkflowCode) {
                $etatPayload['workflow_code'] = $enum->value;
            }
            if ($hasIsEditableOnly) {
                $etatPayload['is_editable_only_by_formateur'] = $enum->isEditableOnlyByFormateur();
            }

            DB::table('etat_realisation_taches')->insert($etatPayload);
        }
    }

    protected function backfillHistoricalRattrapages(): void
    {
        if (
            !Schema::hasTable('realisation_taches')
            || !Schema::hasColumn('realisation_taches', 'is_rattrapage')
            || !Schema::hasTable('realisation_projets')
            || !Schema::hasColumn('realisation_projets', 'cache_est_valide_prototype_premier_essai')
            || !Schema::hasTable('taches')
            || !Schema::hasTable('phase_evaluations')
            || !Schema::hasTable('etat_realisation_taches')
        ) {
            return;
        }

        $hasWorkflowCode = Schema::hasColumn('etat_realisation_taches', 'workflow_code');
        $validatedCodes = WorkflowTacheEnum::validatedValues();

        $query = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('taches as t', 't.id', '=', 'rt.tache_id')
            ->join('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
            ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->where('pe.code', 'N2')
            ->where('rp.cache_est_valide_prototype_premier_essai', 0);

        if ($hasWorkflowCode) {
            $query->whereIn(DB::raw('COALESCE(ert.workflow_code, wt.code)'), $validatedCodes);
        } else {
            $query->whereIn('wt.code', $validatedCodes);
        }

        $rtIds = $query->pluck('rt.id')->map(static fn ($id): int => (int) $id)->all();

        if (!empty($rtIds)) {
            DB::table('realisation_taches')
                ->whereIn('id', $rtIds)
                ->update(['is_rattrapage' => true]);
        }
    }
};
