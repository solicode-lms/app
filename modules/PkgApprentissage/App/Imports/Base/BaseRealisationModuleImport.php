<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprentissage\Models\RealisationModule;

class BaseRealisationModuleImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationModule
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationModule::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationModule
    {
        $values = array_values($row);
        $reference = $values[14] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'module_id' => $values[0] ?? $existingRecord->module_id,
                'apprenant_id' => $values[1] ?? $existingRecord->apprenant_id,
                'progression_cache' => $values[2] ?? $existingRecord->progression_cache,
                'etat_realisation_module_id' => $values[3] ?? $existingRecord->etat_realisation_module_id,
                'note_cache' => $values[4] ?? $existingRecord->note_cache,
                'bareme_cache' => $values[5] ?? $existingRecord->bareme_cache,
                'dernier_update' => $values[6] ?? $existingRecord->dernier_update,
                'bareme_non_evalue_cache' => $values[7] ?? $existingRecord->bareme_non_evalue_cache,
                'commentaire_formateur' => $values[8] ?? $existingRecord->commentaire_formateur,
                'date_debut' => $values[9] ?? $existingRecord->date_debut,
                'note_cc_officielle' => $values[10] ?? $existingRecord->note_cc_officielle,
                'date_fin' => $values[11] ?? $existingRecord->date_fin,
                'note_efm_officielle' => $values[12] ?? $existingRecord->note_efm_officielle,
                'statut_docimologique' => $values[13] ?? $existingRecord->statut_docimologique,
                'progression_ideal_cache' => $values[15] ?? $existingRecord->progression_ideal_cache,
                'taux_rythme_cache' => $values[16] ?? $existingRecord->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $values[17] ?? $existingRecord->pourcentage_non_valide_cache,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationModule([
            'module_id' => $values[0] ?? null,
            'apprenant_id' => $values[1] ?? null,
            'progression_cache' => $values[2] ?? null,
            'etat_realisation_module_id' => $values[3] ?? null,
            'note_cache' => $values[4] ?? null,
            'bareme_cache' => $values[5] ?? null,
            'dernier_update' => $values[6] ?? null,
            'bareme_non_evalue_cache' => $values[7] ?? null,
            'commentaire_formateur' => $values[8] ?? null,
            'date_debut' => $values[9] ?? null,
            'note_cc_officielle' => $values[10] ?? null,
            'date_fin' => $values[11] ?? null,
            'note_efm_officielle' => $values[12] ?? null,
            'statut_docimologique' => $values[13] ?? null,
            'reference' => $reference,
            'progression_ideal_cache' => $values[15] ?? null,
            'taux_rythme_cache' => $values[16] ?? null,
            'pourcentage_non_valide_cache' => $values[17] ?? null,
        ]);
    }
}
