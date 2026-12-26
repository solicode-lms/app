<?php
// Gapp v3



namespace Modules\PkgApprenants\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprenants\Models\Groupe;

class BaseGroupeImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Groupe
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Groupe::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Groupe
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'code' => $values[0] ?? $existingRecord->code,
                'nom' => $values[1] ?? $existingRecord->nom,
                'description' => $values[2] ?? $existingRecord->description,
                'filiere_id' => $values[3] ?? $existingRecord->filiere_id,
                'annee_formation_id' => $values[4] ?? $existingRecord->annee_formation_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Groupe([
            'code' => $values[0] ?? null,
            'nom' => $values[1] ?? null,
            'description' => $values[2] ?? null,
            'filiere_id' => $values[3] ?? null,
            'annee_formation_id' => $values[4] ?? null,
            'reference' => $reference,
        ]);
    }
}
