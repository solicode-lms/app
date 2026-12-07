<?php

use Illuminate\Database\Migrations\Migration;
use Modules\Core\Models\SysColor;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

return new class extends Migration
{
    /**
     * Ajoute le statut `EN_EVALUATION` et synchronise `etat_realisation_taches` pour les formateurs.
     */
    public function up(): void
    {
        $infoColorId = SysColor::where('reference', 'info')->value('id')
            ?? SysColor::where('reference', 'primary')->value('id');

        $workflow = WorkflowTache::firstOrCreate(
            ['code' => 'EN_EVALUATION'],
            [
                'titre' => 'En évaluation',
                'description' => 'La tâche soumise est actuellement en cours d\'évaluation par le formateur.',
                'reference' => 'EN_EVALUATION',
                'ordre' => 15,
                'sys_color_id' => $infoColorId,
                'is_editable_only_by_formateur' => true,
            ]
        );

        app(WorkflowTacheService::class)->resyncEtatsPourWorkflow($workflow);
    }

    /**
     * Détache et supprime le statut `EN_EVALUATION`.
     */
    public function down(): void
    {
        $workflow = WorkflowTache::where('code', 'EN_EVALUATION')->first();

        if ($workflow) {
            app(WorkflowTacheService::class)->detachEtatsPourWorkflow($workflow);
            $workflow->delete();
        }
    }
};
