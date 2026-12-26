<?php
// Gapp v3



namespace Modules\PkgApprenants\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprenants\Models\NiveauxScolaire;

class BaseNiveauxScolaireImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?NiveauxScolaire
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return NiveauxScolaire::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?NiveauxScolaire
    {
        $values = array_values($row);
        $reference = $values[3] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'code' => $values[0] ?? $existingRecord->code,
                'nom' => $values[1] ?? $existingRecord->nom,
                'description' => $values[2] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new NiveauxScolaire([
            'code' => $values[0] ?? null,
            'nom' => $values[1] ?? null,
            'description' => $values[2] ?? null,
            'reference' => $reference,
        ]);
    }
}
