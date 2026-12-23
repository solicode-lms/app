<?php
// Gapp v3



namespace Modules\PkgCreationProjet\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCreationProjet\Models\Livrable;

class BaseLivrableImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Livrable
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Livrable::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Livrable
    {
        $values = array_values($row);
        $reference = $values[4] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'nature_livrable_id' => $values[0] ?? $existingRecord->nature_livrable_id,
                'titre' => $values[1] ?? $existingRecord->titre,
                'projet_id' => $values[2] ?? $existingRecord->projet_id,
                'description' => $values[3] ?? $existingRecord->description,
                'is_affichable_seulement_par_formateur' => $values[5] ?? $existingRecord->is_affichable_seulement_par_formateur,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Livrable([
            'nature_livrable_id' => $values[0] ?? null,
            'titre' => $values[1] ?? null,
            'projet_id' => $values[2] ?? null,
            'description' => $values[3] ?? null,
            'reference' => $reference,
            'is_affichable_seulement_par_formateur' => $values[5] ?? null,
        ]);
    }
}
