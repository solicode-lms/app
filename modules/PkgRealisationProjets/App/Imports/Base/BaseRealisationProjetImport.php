<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationProjets\Models\RealisationProjet;

class BaseRealisationProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationProjet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationProjet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationProjet
    {
        $values = array_values($row);
        $reference = $values[15] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'affectation_projet_id' => $values[0] ?? $existingRecord->affectation_projet_id,
                'apprenant_id' => $values[1] ?? $existingRecord->apprenant_id,
                'etats_realisation_projet_id' => $values[2] ?? $existingRecord->etats_realisation_projet_id,
                'cache_date_premiere_soumission' => $values[3] ?? $existingRecord->cache_date_premiere_soumission,
                'progression_validation_cache' => $values[4] ?? $existingRecord->progression_validation_cache,
                'cache_date_lancement' => $values[5] ?? $existingRecord->cache_date_lancement,
                'note_cache' => $values[6] ?? $existingRecord->note_cache,
                'date_debut' => $values[7] ?? $existingRecord->date_debut,
                'cache_nombre_tentatives_prototype' => $values[8] ?? $existingRecord->cache_nombre_tentatives_prototype,
                'date_fin' => $values[9] ?? $existingRecord->date_fin,
                'cache_est_valide_prototype_premier_essai' => $values[10] ?? $existingRecord->cache_est_valide_prototype_premier_essai,
                'cache_date_validation_prototype' => $values[11] ?? $existingRecord->cache_date_validation_prototype,
                'bareme_cache' => $values[12] ?? $existingRecord->bareme_cache,
                'progression_execution_cache' => $values[13] ?? $existingRecord->progression_execution_cache,
                'rapport' => $values[14] ?? $existingRecord->rapport,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationProjet([
            'affectation_projet_id' => $values[0] ?? null,
            'apprenant_id' => $values[1] ?? null,
            'etats_realisation_projet_id' => $values[2] ?? null,
            'cache_date_premiere_soumission' => $values[3] ?? null,
            'progression_validation_cache' => $values[4] ?? null,
            'cache_date_lancement' => $values[5] ?? null,
            'note_cache' => $values[6] ?? null,
            'date_debut' => $values[7] ?? null,
            'cache_nombre_tentatives_prototype' => $values[8] ?? null,
            'date_fin' => $values[9] ?? null,
            'cache_est_valide_prototype_premier_essai' => $values[10] ?? null,
            'cache_date_validation_prototype' => $values[11] ?? null,
            'bareme_cache' => $values[12] ?? null,
            'progression_execution_cache' => $values[13] ?? null,
            'rapport' => $values[14] ?? null,
            'reference' => $reference,
        ]);
    }
}
