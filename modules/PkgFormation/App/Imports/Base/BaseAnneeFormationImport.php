<?php
// Gapp v3



namespace Modules\PkgFormation\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgFormation\Models\AnneeFormation;

class BaseAnneeFormationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?AnneeFormation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return AnneeFormation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?AnneeFormation
    {
        $values = array_values($row);
        $reference = $values[3] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'titre' => $values[0] ?? $existingRecord->titre,
                'date_debut' => $values[1] ?? $existingRecord->date_debut,
                'date_fin' => $values[2] ?? $existingRecord->date_fin,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new AnneeFormation([
            'titre' => $values[0] ?? null,
            'date_debut' => $values[1] ?? null,
            'date_fin' => $values[2] ?? null,
            'reference' => $reference,
        ]);
    }
}
