<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;

class BaseLivrablesRealisationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?LivrablesRealisation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return LivrablesRealisation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?LivrablesRealisation
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'livrable_id' => $values[0] ?? $existingRecord->livrable_id,
                'lien' => $values[1] ?? $existingRecord->lien,
                'titre' => $values[2] ?? $existingRecord->titre,
                'description' => $values[3] ?? $existingRecord->description,
                'realisation_projet_id' => $values[4] ?? $existingRecord->realisation_projet_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new LivrablesRealisation([
            'livrable_id' => $values[0] ?? null,
            'lien' => $values[1] ?? null,
            'titre' => $values[2] ?? null,
            'description' => $values[3] ?? null,
            'realisation_projet_id' => $values[4] ?? null,
            'reference' => $reference,
        ]);
    }
}
