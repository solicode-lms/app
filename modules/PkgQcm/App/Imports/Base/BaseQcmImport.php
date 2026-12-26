<?php
// Gapp v3



namespace Modules\PkgQcm\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgQcm\Models\Qcm;

class BaseQcmImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Qcm
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Qcm::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Qcm
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'titre' => $values[1] ?? $existingRecord->titre,
                'description' => $values[2] ?? $existingRecord->description,
                'duree_minutes' => $values[3] ?? $existingRecord->duree_minutes,
                'is_duree_limitee' => $values[4] ?? $existingRecord->is_duree_limitee,
                'is_publie' => $values[5] ?? $existingRecord->is_publie,
                'formateur_id' => $values[6] ?? $existingRecord->formateur_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Qcm([
            'reference' => $reference,
            'titre' => $values[1] ?? null,
            'description' => $values[2] ?? null,
            'duree_minutes' => $values[3] ?? null,
            'is_duree_limitee' => $values[4] ?? null,
            'is_publie' => $values[5] ?? null,
            'formateur_id' => $values[6] ?? null,
        ]);
    }
}
