<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgEvaluateurs\Models\Evaluateur;

class BaseEvaluateurImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Evaluateur
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Evaluateur::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Evaluateur
    {
        $values = array_values($row);
        $reference = $values[6] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'nom' => $values[0] ?? $existingRecord->nom,
                'prenom' => $values[1] ?? $existingRecord->prenom,
                'email' => $values[2] ?? $existingRecord->email,
                'organism' => $values[3] ?? $existingRecord->organism,
                'telephone' => $values[4] ?? $existingRecord->telephone,
                'user_id' => $values[5] ?? $existingRecord->user_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Evaluateur([
            'nom' => $values[0] ?? null,
            'prenom' => $values[1] ?? null,
            'email' => $values[2] ?? null,
            'organism' => $values[3] ?? null,
            'telephone' => $values[4] ?? null,
            'user_id' => $values[5] ?? null,
            'reference' => $reference,
        ]);
    }
}
