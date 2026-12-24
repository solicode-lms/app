<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Models\SysColor;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

return new class extends Migration
{
    public function up(): void
    {
        $this->alignerWorkflowBesoinAide();

        if (Schema::hasTable('tache_affectations') && !Schema::hasColumn('tache_affectations', 'date_fin_live_coding_collectif')) {
            Schema::table('tache_affectations', function (Blueprint $table) {
                $table->dateTime('date_fin_live_coding_collectif')->nullable()->after('apprenant_live_coding_cache');
            });
        }

        if (Schema::hasTable('widgets')) {
            DB::table('widgets')
                ->where('reference', 'RemediationBlocageWidget')
                ->update([
                    'name' => "Besoin d'aide & Blocages",
                    'label' => "Apprenants à accompagner (Besoin d'aide / Blocages)",
                    'definition_metier' => "Regroupe les demandes Besoin d'aide (BESOIN_AIDE et suivis ouverts non encore marqués Traités par le formateur) ainsi que les inactivités en séance ; permet aussi à l'apprenant de demander de l'aide ou de reprendre librement en cours.",
                    'formule_label' => "Suivis ouverts (est_traite = false) + BESOIN_AIDE (auto > seuil_blocage_minutes ou demande apprenant) + Inactifs séance",
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tache_affectations') && Schema::hasColumn('tache_affectations', 'date_fin_live_coding_collectif')) {
            Schema::table('tache_affectations', function (Blueprint $table) {
                $table->dropColumn('date_fin_live_coding_collectif');
            });
        }

        if (Schema::hasTable('workflow_taches')) {
            $besoinAide = WorkflowTache::where('code', 'BESOIN_AIDE')->first();
            $enRem = WorkflowTache::where('code', 'EN_REMEDIATION')->first();

            if ($besoinAide && !$enRem) {
                $besoinAide->update([
                    'code' => 'EN_REMEDIATION',
                    'titre' => 'En remédiation',
                    'reference' => 'EN_REMEDIATION',
                    'is_editable_only_by_formateur' => false,
                ]);
                app(WorkflowTacheService::class)->updateEtatsPourWorkflow($besoinAide->fresh());
            }
        }

        if (Schema::hasTable('widgets')) {
            DB::table('widgets')
                ->where('reference', 'RemediationBlocageWidget')
                ->update([
                    'name' => 'Remédiation & Blocages',
                    'label' => 'Apprenants à accompagner (Remédiation / Inactivité)',
                    'updated_at' => now(),
                ]);
        }
    }

    private function alignerWorkflowBesoinAide(): void
    {
        if (!Schema::hasTable('workflow_taches')) {
            return;
        }

        $enRemediation = WorkflowTache::where('code', 'EN_REMEDIATION')->first();
        $besoinAide = WorkflowTache::where('code', 'BESOIN_AIDE')->first();
        $workflowService = app(WorkflowTacheService::class);
        $titreCible = "Besoin d'aide";
        $descriptionCible = "L'apprenant a besoin d'aide ou d'un accompagnement sur cette tâche.";

        if ($enRemediation && !$besoinAide) {
            $enRemediation->update([
                'code' => 'BESOIN_AIDE',
                'titre' => $titreCible,
                'description' => $descriptionCible,
                'reference' => 'BESOIN_AIDE',
                'is_editable_only_by_formateur' => false,
            ]);
            $workflowService->updateEtatsPourWorkflow($enRemediation->fresh());
            return;
        }

        if ($enRemediation && $besoinAide) {
            $besoinAide->update([
                'titre' => $titreCible,
                'description' => $descriptionCible,
                'reference' => 'BESOIN_AIDE',
                'is_editable_only_by_formateur' => false,
            ]);

            $anciensEtats = EtatRealisationTache::withoutGlobalScopes()
                ->where('workflow_tache_id', $enRemediation->id)
                ->get();

            foreach ($anciensEtats as $ancienEtat) {
                $etatCible = EtatRealisationTache::withoutGlobalScopes()
                    ->where('workflow_tache_id', $besoinAide->id)
                    ->where('formateur_id', $ancienEtat->formateur_id)
                    ->first();

                if ($etatCible) {
                    RealisationTache::withoutGlobalScopes()
                        ->where('etat_realisation_tache_id', $ancienEtat->id)
                        ->update(['etat_realisation_tache_id' => $etatCible->id]);
                    $ancienEtat->delete();
                } else {
                    $ancienEtat->update(['workflow_tache_id' => $besoinAide->id]);
                }
            }

            $workflowService->updateEtatsPourWorkflow($besoinAide->fresh());
            $enRemediation->delete();
            return;
        }

        if ($besoinAide) {
            $besoinAide->update([
                'titre' => $titreCible,
                'description' => $descriptionCible,
                'reference' => 'BESOIN_AIDE',
                'is_editable_only_by_formateur' => false,
            ]);
            $workflowService->updateEtatsPourWorkflow($besoinAide->fresh());
            return;
        }

        $colorId = SysColor::where('reference', 'warning')->value('id');
        $nouveauWorkflow = WorkflowTache::create([
            'code' => 'BESOIN_AIDE',
            'titre' => $titreCible,
            'description' => $descriptionCible,
            'reference' => 'BESOIN_AIDE',
            'ordre' => 11,
            'sys_color_id' => $colorId,
            'is_editable_only_by_formateur' => false,
        ]);
        $workflowService->resyncEtatsPourWorkflow($nouveauWorkflow);
    }
};
