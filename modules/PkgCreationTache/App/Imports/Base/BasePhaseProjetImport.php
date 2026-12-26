<?php
// Gapp v3



namespace Modules\PkgCreationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCreationTache\Models\PhaseProjet;

class BasePhaseProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?PhaseProjet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return PhaseProjet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?PhaseProjet
    {
        $values = array_values($row);
        $reference = $values[4] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'nom' => $values[1] ?? $existingRecord->nom,
                'description' => $values[2] ?? $existingRecord->description,
                'code' => $values[3] ?? $existingRecord->code,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new PhaseProjet([
            'ordre' => $values[0] ?? null,
            'nom' => $values[1] ?? null,
            'description' => $values[2] ?? null,
            'code' => $values[3] ?? null,
            'reference' => $reference,
        ]);
    }
}
