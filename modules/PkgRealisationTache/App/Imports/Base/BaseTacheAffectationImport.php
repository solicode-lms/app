<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationTache\Models\TacheAffectation;

class BaseTacheAffectationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?TacheAffectation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return TacheAffectation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?TacheAffectation
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'tache_id' => $values[0] ?? $existingRecord->tache_id,
                'affectation_projet_id' => $values[1] ?? $existingRecord->affectation_projet_id,
                'pourcentage_realisation_cache' => $values[2] ?? $existingRecord->pourcentage_realisation_cache,
                'seuil_live_coding' => $values[3] ?? $existingRecord->seuil_live_coding,
                'apprenant_live_coding_cache' => $values[4] ?? $existingRecord->apprenant_live_coding_cache,
                'date_fin_live_coding_collectif' => $values[6] ?? $existingRecord->date_fin_live_coding_collectif,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new TacheAffectation([
            'tache_id' => $values[0] ?? null,
            'affectation_projet_id' => $values[1] ?? null,
            'pourcentage_realisation_cache' => $values[2] ?? null,
            'seuil_live_coding' => $values[3] ?? null,
            'apprenant_live_coding_cache' => $values[4] ?? null,
            'reference' => $reference,
            'date_fin_live_coding_collectif' => $values[6] ?? null,
        ]);
    }
}
